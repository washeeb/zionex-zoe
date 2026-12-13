import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { App } from './App'

// Part 12b: the backups list, Back up now, and what the page says when the server is not ready.

type Reply = [number, unknown]

function server(routes: Record<string, Reply>) {
  const sent: { method: string; path: string }[] = []
  vi.stubGlobal('fetch', vi.fn(async (path: string, init: RequestInit) => {
    const method = init?.method ?? 'GET'
    sent.push({ method, path })
    const [status, body] = routes[`${method} ${path}`] ?? [404, { message: 'Not found' }]
    return new Response(JSON.stringify(body), { status })
  }))
  return sent
}

const me = { id: '1', name: 'IT Person', email: 'it@example.test', must_set_up_two_step: false, must_change_password: false, two_step: [], passkeys: 0, roles: [] }
const shell = { church: { name: 'Grace Chapel International', short_name: 'GCI', has_logo: false }, menu: { tabs: [], create: [] },
  prefs: { look: 'side', appearance: 'light', favourites: [], portal: null }, todo: { count: 0, url: '/todo' }, can_let_support_connect: false, idle_minutes: 0 }
const base = (backups: unknown): Record<string, Reply> => ({
  'GET /api/public': [200, { installed: true, name: 'Grace Chapel International', short_name: 'GCI', has_logo: false, product: 'ZionEX Zoe' }],
  'GET /auth/me': [200, me],
  'GET /api/account/access': [200, { permissions: ['backups.manage'], church_wide: ['backups.manage'], rank: 0 }],
  'GET /api/licence': [200, { state: 'active', read_only: false, message: null, days_left: 300 }],
  'GET /api/notifications': [200, { unread: 0, items: [] }],
  'GET /api/shell': [200, shell],
  'GET /api/backups': [200, backups],
  'POST /api/backups': [202, { started: true }],
})
const setup = { passphrase_set: true, tools: 'pg_dump (PostgreSQL) 17.6', folder: '/var/www/zoe/server/storage/app/backups', time: '02:00', keep: 7 }

afterEach(() => { cleanup(); vi.unstubAllGlobals(); window.history.replaceState({}, '', '/') })

describe('backups', () => {
  it('lists backups with their checks and starts one', async () => {
    window.history.replaceState({}, '', '/app/backups')
    const sent = server(base({ setup, runs: [{ id: 'r1', file_name: 'zionex-zoe-hq-20261212-020000.synbak', status: 'ok', started_by: 'Nightly backup',
      started_at: '2026-12-12T02:00:00Z', finished_at: '2026-12-12T02:01:00Z', size_bytes: 52428800, error: null, verified_at: '2026-12-13T04:30:00Z',
      verify_result: 'Restore drill passed: every counted table matches', verify_ok: true, on_server: true }] }))
    render(<App />)
    expect(await screen.findByText('Nightly backup')).toBeTruthy()
    expect(screen.getByText('50.0 MB')).toBeTruthy()
    expect(screen.getByText('Passed')).toBeTruthy()
    expect(screen.getByRole('link', { name: 'Download' }).getAttribute('href')).toBe('/api/backups/r1/download')
    fireEvent.click(screen.getByRole('button', { name: 'Back up now' }))
    await waitFor(() => expect(sent.some((s) => s.method === 'POST' && s.path === '/api/backups')).toBe(true))
    expect(await screen.findByText(/The backup is being made/)).toBeTruthy()
  })

  it('says how to set the passphrase before any backup can be made', async () => {
    window.history.replaceState({}, '', '/app/backups')
    server(base({ setup: { ...setup, passphrase_set: false }, runs: [] }))
    render(<App />)
    expect(await screen.findByText('No backup passphrase yet')).toBeTruthy()
    expect((screen.getByRole('button', { name: 'Back up now' }) as HTMLButtonElement).disabled).toBe(true)
  })

  it('lists the places copies go to, without their secrets, and adds one after its test', async () => {
    window.history.replaceState({}, '', '/app/backups')
    const types = [{ type: 'folder', label: 'Folder (USB drive, second disk, network share)', fields: [{ key: 'path', label: 'Folder path', secret: false }] },
      { type: 's3', label: 'S3-compatible storage', fields: [{ key: 'bucket', label: 'Bucket', secret: false }, { key: 'secret', label: 'Secret access key', secret: true }] }]
    const routes = base({ setup, types, destinations: [{ id: 'd1', name: 'Backblaze', type: 's3', keep: 14, is_active: true, config: { bucket: 'church', secret: '••••' },
      last_ok_at: null, last_error: 'Storage answered 403: Access Denied' }],
    runs: [{ id: 'r1', file_name: 'a.synbak', status: 'ok', started_by: 'Nightly backup', started_at: '2026-12-12T02:00:00Z', finished_at: null, size_bytes: 1000, error: 'Not copied to Backblaze',
      verified_at: null, verify_result: null, verify_ok: null, on_server: true, copies: [{ id: 'd1', name: 'Backblaze', ok: false, error: 'Access Denied' }] }] })
    routes['POST /api/backups/destinations'] = [201, { id: 'd2' }]
    const sent: { method: string; path: string; body?: string }[] = []
    vi.stubGlobal('fetch', vi.fn(async (path: string, init: RequestInit) => {
      const method = init?.method ?? 'GET'
      sent.push({ method, path, body: init?.body as string | undefined })
      const [status, body] = routes[`${method} ${path}`] ?? [404, { message: 'Not found' }]
      return new Response(JSON.stringify(body), { status })
    }))
    render(<App />)
    expect(await screen.findByText('Backblaze')).toBeTruthy()
    expect(screen.getByText('Copied to 0 of 1 place')).toBeTruthy()
    expect(screen.getByText(/Access Denied/, { selector: 'td' })).toBeTruthy()
    fireEvent.click(await screen.findByRole('button', { name: 'Add a place' }))
    fireEvent.change(await screen.findByLabelText(/^Name/), { target: { value: 'USB drive' } })
    fireEvent.change(await screen.findByLabelText(/Folder path/), { target: { value: 'E:\\Backups' } })
    // hidden: true: under a full parallel run Fluent keeps the dialog's layer aria-hidden for a while as it opens (jsdom has no motion).
    fireEvent.click(await screen.findByRole('button', { name: 'Test and save', hidden: true }))
    await waitFor(() => expect(sent.some((s) => s.method === 'POST' && s.path === '/api/backups/destinations')).toBe(true))
    const body = JSON.parse(sent.find((s) => s.method === 'POST' && s.path === '/api/backups/destinations')!.body!)
    expect(body).toEqual({ name: 'USB drive', type: 'folder', keep: 14, is_active: true, config: { path: 'E:\\Backups' } })
  })

  it('changes a place with its secret left empty, so the saved one is kept', async () => {
    window.history.replaceState({}, '', '/app/backups')
    const types = [{ type: 's3', label: 'S3-compatible storage', fields: [{ key: 'bucket', label: 'Bucket', secret: false }, { key: 'secret', label: 'Secret access key', secret: true }] }]
    server(base({ setup, types, runs: [], destinations: [{ id: 'd1', name: 'Backblaze', type: 's3', keep: 14, is_active: true, config: { bucket: 'church', secret: '••••' }, last_ok_at: null, last_error: null }] }))
    render(<App />)
    fireEvent.click(await screen.findByRole('button', { name: 'Change' }))
    expect((await screen.findByLabelText(/Secret access key/) as HTMLInputElement).value).toBe('')
    expect((screen.getByLabelText(/Bucket/) as HTMLInputElement).value).toBe('church')
    expect(screen.getByText('Leave empty to keep the saved one.')).toBeTruthy()
  })
})
