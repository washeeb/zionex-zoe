import { cleanup, fireEvent, render, screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { App } from './App'

// Part 6a screens: writing an SMS (who gets it, the words, sending) and the settings keeping keys out of sight;
// WhatsApp through the church's own account (2026-12-13).

type Reply = [number, unknown]

function server(routes: Record<string, Reply | ((path: string) => Reply)>) {
  const sent: { method: string; path: string; body: unknown }[] = []
  vi.stubGlobal('fetch', vi.fn(async (path: string, init: RequestInit) => {
    const method = init?.method ?? 'GET'
    sent.push({ method, path, body: init?.body && typeof init.body === 'string' ? JSON.parse(init.body) : null })
    const r = routes[`${method} ${path}`] ?? routes[`${method} ${path.split('?')[0]}`]
    const [status, body] = typeof r === 'function' ? r(path) : r ?? [404, { message: 'Not found' }]
    return new Response(JSON.stringify(body), { status })
  }))
  return sent
}

const me = { id: '1', name: 'Pastor Esi', email: 'pastor@example.test', must_set_up_two_step: false, must_change_password: false, two_step: [], passkeys: 0, roles: [] }
const shell = { church: { name: 'Grace Chapel International', short_name: 'GCI', has_logo: false }, menu: { tabs: [], create: [] },
  prefs: { look: 'side', appearance: 'light', favourites: [], portal: null }, todo: { count: 0, url: '/todo' }, can_let_support_connect: false, idle_minutes: 0 }
const base = {
  'GET /api/public': [200, { installed: true, name: 'Grace Chapel International', short_name: 'GCI', has_logo: false, product: 'ZionEX Zoe' }],
  'GET /auth/me': [200, me],
  'GET /api/account/access': [200, { permissions: ['messages.send'], church_wide: [], rank: 0 }],
  'GET /api/licence': [200, { state: 'active', read_only: false, message: null, days_left: 300 }],
  'GET /api/notifications': [200, { unread: 0, items: [] }],
  'GET /api/shell': [200, shell],
} satisfies Record<string, Reply>
const MID = '0193b6e0-0000-7000-8000-0000000000aa'
const options = {
  places: [{ id: 'a1', name: 'Lamashegu Assembly', level: 'assembly' }], groups: [{ id: 'g1', name: 'Choir', unit: 'Lamashegu Assembly' }], departments: [],
  stages: [{ id: 's1', name: 'Member' }], templates: [{ id: 't1', name: 'Welcome', channel: 'sms', subject: null, body: 'Welcome {first_name}!' }],
  placeholders: { '{first_name}': 'First name', '{name}': 'Full name' }, sms: { ready: true, provider: 'Arkesel', sender: 'Grace', max: 640 },
  whatsapp: { ready: false, max: 1000 }, email: { ready: false, max: 20000 }, skipped: { no_address: 'No number or e-mail', refused: 'Said no to messages' }, can_set_up: false,
}

const whatsappOff = { ready: false, via: 'own', own_ready: false, reports: false, webhook_url: 'https://church.example.test/hooks/whatsapp', verify_token: null, fields: {
  phone_number_id: { label: 'Phone number ID', secret: false, value: '', saved: null }, token: { label: 'Access token', secret: true, value: '', saved: null },
  template: { label: 'Template name', secret: false, value: '', saved: null }, language: { label: 'Template language', secret: false, value: '', saved: null },
  app_secret: { label: 'App secret', secret: true, value: '', saved: null } } }

afterEach(() => { cleanup(); vi.unstubAllGlobals(); window.history.replaceState({}, '', '/') })

describe('messages', () => {
  it('writes an SMS from a saved wording, says who gets it, and sends it', async () => {
    window.history.replaceState({}, '', '/app/messages/new?channel=sms')
    sessionStorage.clear()
    const sent = server({
      ...base,
      'GET /api/messages/options': [200, options],
      'POST /api/messages/preview': [200, { total: 5, will_get: 3, skipped: { no_address: 1, refused: 1 }, parts: 3, sample: ['Ama Mensah', 'Kofi Mensah', 'Esi Mensah'],
        measure: { parts: 1, plain: true, length: 21 } }],
      'POST /api/messages': [201, { id: MID }],
      [`GET /api/messages/${MID}`]: [200, { id: MID, channel: 'sms', subject: null, preview: 'Welcome', audience: 'Everyone at Lamashegu Assembly', status: 'sent',
        send_at: '2026-12-13T09:00:00Z', by: 'Pastor Esi', unit_id: 'a1', body: 'Welcome {first_name}!', error: null, cancel_reason: null, finished_at: null,
        figures: { queued: 0, sent: 1, delivered: 2, failed: 0, skipped: 2, parts: 3 }, skipped: {}, skip_labels: {}, can: { cancel: false, retry: false } }],
      [`GET /api/messages/${MID}/recipients`]: [200, { rows: [], total: 0 }],
    })
    render(<App />)
    expect(await screen.findByRole('heading', { name: 'New SMS' })).toBeTruthy()
    fireEvent.change(screen.getByLabelText('Start from a saved wording'), { target: { value: 't1' } })
    expect((screen.getByLabelText(/^Message/) as HTMLTextAreaElement).value).toBe('Welcome {first_name}!')
    expect(await screen.findByText('3 people get it')).toBeTruthy()
    expect(screen.getByText('1 not: Said no to messages')).toBeTruthy()
    fireEvent.click(screen.getByRole('button', { name: 'Send it' }))
    await vi.waitFor(() => expect(sent.some((r) => r.method === 'POST' && r.path === '/api/messages')).toBe(true))
    const body = sent.find((r) => r.method === 'POST' && r.path === '/api/messages')!.body as Record<string, unknown>
    expect(body).toMatchObject({ unit_id: 'a1', channel: 'sms', body: 'Welcome {first_name}!', send_at: null })
    expect(await screen.findByText('SMS used')).toBeTruthy()
  })

  it('never shows the provider keys back, and keeps them when left empty', async () => {
    window.history.replaceState({}, '', '/app/message-settings')
    sessionStorage.clear()
    const settings = { sms_provider: 'arkesel', sms_sender: 'Grace', country_code: '233', audience_rule: 'not_refused', ready: true,
      providers: { hubtel: 'Hubtel', arkesel: 'Arkesel', mnotify: 'mNotify (BMS)', twilio: 'Twilio' },
      keys: { arkesel: { api_key: { label: 'API key', saved: '…1234' } }, hubtel: {}, mnotify: {}, twilio: {} },
      audience_rules: { not_refused: 'Everyone who has not said no', agreed: 'Only those who agreed to messages' }, email_ready: false, mail_from: null,
      whatsapp: whatsappOff, credit: null }
    const sent = server({ ...base, 'GET /api/message-settings': [200, settings], 'PUT /api/message-settings': [200, settings] })
    render(<App />)
    expect(await screen.findByText('Saved (…1234). Leave empty to keep it.')).toBeTruthy()
    expect((screen.getByLabelText('API key') as HTMLInputElement).value).toBe('')
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await vi.waitFor(() => expect(sent.some((r) => r.method === 'PUT')).toBe(true))
    expect(sent.find((r) => r.method === 'PUT')!.body).toMatchObject({ sms_provider: 'arkesel', keys: {} })
    expect(await screen.findByText('Saved.')).toBeTruthy()
  })

  it('connects the church WhatsApp account, never shows its secrets, and shows the webhook details for Meta', async () => {
    window.history.replaceState({}, '', '/app/message-settings')
    sessionStorage.clear()
    const settings = { sms_provider: null, sms_sender: null, country_code: '233', audience_rule: 'not_refused', ready: false, providers: { arkesel: 'Arkesel' },
      keys: { arkesel: {} }, audience_rules: { not_refused: 'Everyone who has not said no' }, email_ready: false, mail_from: null, whatsapp: whatsappOff, credit: null }
    const on = { ...settings, whatsapp: { ready: true, reports: true, webhook_url: 'https://church.example.test/hooks/whatsapp', verify_token: 'vt-abc',
      fields: { ...whatsappOff.fields, phone_number_id: { ...whatsappOff.fields.phone_number_id, value: '109876543210' },
        token: { ...whatsappOff.fields.token, saved: '…4321' }, template: { ...whatsappOff.fields.template, value: 'zoe_message' },
        app_secret: { ...whatsappOff.fields.app_secret, saved: '…9876' } } } }
    const sent = server({ ...base, 'GET /api/message-settings': [200, settings], 'PUT /api/message-settings/whatsapp': [200, on] })
    render(<App />)
    fireEvent.change(await screen.findByLabelText(/^Phone number ID/), { target: { value: '109876543210' } })
    fireEvent.change(screen.getByLabelText(/^Access token/), { target: { value: 'EAAG-typed' } })
    fireEvent.change(screen.getByLabelText(/^Template name/), { target: { value: 'zoe_message' } })
    fireEvent.click(screen.getByRole('button', { name: 'Save WhatsApp' }))
    await vi.waitFor(() => expect(sent.some((r) => r.method === 'PUT')).toBe(true))
    expect(sent.find((r) => r.method === 'PUT')!.body).toMatchObject({ phone_number_id: '109876543210', token: 'EAAG-typed', template: 'zoe_message' })
    expect((await screen.findByLabelText('Verify token') as HTMLInputElement).value).toBe('vt-abc')
    expect((screen.getByLabelText(/^Access token/) as HTMLInputElement).value).toBe('')
    expect(screen.getByText('Saved (…4321). Leave empty to keep it.')).toBeTruthy()
    expect(screen.getByRole('button', { name: 'Switch WhatsApp off' })).toBeTruthy()
  })

  it('offers SyncLytics credit for WhatsApp once the church has some, without asking for keys', async () => {
    window.history.replaceState({}, '', '/app/message-settings')
    sessionStorage.clear()
    const settings = { sms_provider: null, sms_sender: null, country_code: '233', audience_rule: 'not_refused', ready: false,
      providers: { arkesel: 'Arkesel', synclytics: 'SyncLytics credit' }, keys: { arkesel: {}, synclytics: {} }, audience_rules: { not_refused: 'Everyone who has not said no' },
      email_ready: false, mail_from: null, whatsapp: whatsappOff, credit: { sms: 900, whatsapp: 50, sender: 'SyncLytics', at: '2026-12-13T03:15:00Z' } }
    const sent = server({ ...base, 'GET /api/message-settings': [200, settings], 'PUT /api/message-settings/whatsapp': [200, { ...settings, whatsapp: { ...whatsappOff, ready: true, via: 'synclytics' } }] })
    render(<App />)
    fireEvent.click(await screen.findByLabelText(/^SyncLytics credit \(50 WhatsApp messages left\)/))
    expect(screen.queryByLabelText(/^Access token/)).toBeNull()
    fireEvent.click(screen.getByRole('button', { name: 'Save WhatsApp' }))
    await vi.waitFor(() => expect(sent.some((r) => r.method === 'PUT')).toBe(true))
    expect(sent.find((r) => r.method === 'PUT')!.body).toEqual({ via: 'synclytics' })
  })
})
