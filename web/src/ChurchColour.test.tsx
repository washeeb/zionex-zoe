import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { App } from './App'
import { ZOE } from './brand'

// Owner 2026-12-13: the church's own colour, and the church-year colours (free, off by default) on Church details.

type Reply = [number, unknown]

function server(routes: Record<string, Reply>) {
  const sent: { method: string; path: string; body: unknown }[] = []
  vi.stubGlobal('fetch', vi.fn(async (path: string, init: RequestInit) => {
    const method = init?.method ?? 'GET'
    sent.push({ method, path, body: typeof init?.body === 'string' ? JSON.parse(init.body) : null })
    const [status, body] = routes[`${method} ${path}`] ?? [404, { message: 'Not found' }]
    return new Response(JSON.stringify(body), { status })
  }))
  return sent
}

const me = { id: '1', name: 'Owner', email: 'owner@example.test', must_set_up_two_step: false, must_change_password: false, two_step: [], passkeys: 0, roles: [] }
const shell = { church: { name: 'Grace Chapel International', short_name: 'GCI', has_logo: false, colour: null, season: null }, menu: { tabs: [], create: [] },
  prefs: { look: 'side', appearance: 'light', favourites: [], portal: null }, todo: { count: 0, url: '/todo' }, can_let_support_connect: false, idle_minutes: 0 }
const church = { id: 'c1', name: 'Grace Chapel International', short_name: 'GCI', code: 'GCI', address: 'Tamale', phone: null, email: null, website: null,
  currency: 'GHS', timezone: 'Africa/Accra', uses_areas: true, uses_districts: true, setup_completed_at: null, has_logo: false,
  levels: { area: 'Area', district: 'District' }, colour: null, church_year: false, accent: { colour: null, season: null } }

afterEach(() => { cleanup(); vi.unstubAllGlobals(); window.history.replaceState({}, '', '/') })

describe('church colour', () => {
  it('turns on the church-year colours and says which season it is', async () => {
    window.history.replaceState({}, '', '/app/church')
    const sent = server({
      'GET /api/public': [200, { installed: true, name: 'Grace Chapel International', short_name: 'GCI', has_logo: false, product: 'ZionEX Zoe', colour: null }],
      'GET /auth/me': [200, me],
      'GET /api/account/access': [200, { permissions: ['church.manage'], church_wide: ['church.manage'], rank: 90 }],
      'GET /api/licence': [200, { state: 'active', read_only: false, message: null, days_left: 300 }],
      'GET /api/notifications': [200, { unread: 0, items: [] }],
      'GET /api/shell': [200, shell],
      'GET /api/church': [200, church],
      'PATCH /api/church': [200, { ...church, church_year: true, accent: { colour: ZOE.colour, season: 'Lent' } }],
    })
    render(<App />)
    const picker = await screen.findByLabelText('Church colour') as HTMLInputElement
    expect(picker.value.toLowerCase()).toBe(ZOE.colour.toLowerCase()) // no colour of its own yet: Zoe's
    expect(screen.queryByRole('button', { name: "Use Zoe's colour" })).toBeNull()
    fireEvent.click(screen.getByRole('switch', { name: /Follow the church year/ }))
    fireEvent.click(screen.getByRole('button', { name: 'Save' }))
    await waitFor(() => expect(sent.find((s) => s.method === 'PATCH')?.body).toMatchObject({ church_year: true, colour: null }))
    expect(await screen.findByText(/Now: Lent/)).toBeTruthy()
  })
})
