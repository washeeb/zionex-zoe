import { Badge, Button, Dropdown, Field, Input, MessageBar, MessageBarBody, MessageBarTitle, Option, Switch, Table, TableBody, TableCell, TableHeader, TableHeaderCell, TableRow } from '@fluentui/react-components'
import { useCallback, useEffect, useState } from 'react'
import { del, get, post, put } from '../api'
import { ErrorBar, FormDialog, Loading, PageHeader, useUi } from '../components/ui'

type Run = {
  id: string; file_name: string; status: 'running' | 'ok' | 'failed'; started_by: string; started_at: string; finished_at: string | null
  size_bytes: number | null; error: string | null; verified_at: string | null; verify_result: string | null; verify_ok: boolean | null; on_server: boolean
  copies?: { id: string; name: string; ok: boolean; error: string | null }[]
}
type Place = { id: string; name: string; type: string; keep: number; is_active: boolean; config: Record<string, string>; last_ok_at: string | null; last_error: string | null }
type PlaceType = { type: string; label: string; fields: { key: string; label: string; secret: boolean }[] }
export type BackupList = { setup: { passphrase_set: boolean; tools: string | null; folder: string; time: string; keep: number }; runs: Run[]; destinations?: Place[]; types?: PlaceType[] }
type Draft = { id: string | null; name: string; type: string; keep: string; is_active: boolean; config: Record<string, string> }

const when = (iso: string | null) => (iso ? new Date(iso).toLocaleString('en-GB', { dateStyle: 'medium', timeStyle: 'short' }) : '—')
const size = (b: number | null) => (b == null ? '—' : b < 1048576 ? `${Math.max(1, Math.round(b / 1024))} KB` : `${(b / 1048576).toFixed(1)} MB`)
const STATUS = { running: ['Being made', 'informative'], ok: ['Made', 'success'], failed: ['Failed', 'danger'] } as const

/**
 * Backups (part 12b): the set-up, the list, "Back up now", "Check the newest" (a restore drill into a scratch database)
 * and downloading one. A backup stays encrypted; restoring is done on the server, never from here.
 */
export function BackupsPage() {
  const ui = useUi()
  const [data, setData] = useState<BackupList | null>(null)
  const [error, setError] = useState<unknown>(null)
  const [note, setNote] = useState<string | null>(null)
  const [draft, setDraft] = useState<Draft | null>(null)
  const load = useCallback(() => get<BackupList>('/api/backups').then(setData).catch(setError), [])
  useEffect(() => { void load() }, [load])
  // While one is being made or checked, look again every few seconds.
  const busy = !!data?.runs.some((r) => r.status === 'running') || note !== null
  useEffect(() => {
    if (!busy) return
    const t = window.setInterval(() => { void load() }, 4000)
    return () => window.clearInterval(t)
  }, [busy, load])
  useEffect(() => { if (note && data && !data.runs.some((r) => r.status === 'running')) { const t = window.setTimeout(() => setNote(null), 8000); return () => window.clearTimeout(t) } }, [note, data])

  if (!data) return <div className={ui.page}><PageHeader title="Backups" />{error ? <ErrorBar error={error} /> : <Loading />}</div>
  const { setup } = data
  const ready = setup.passphrase_set && !!setup.tools
  const start = async (path: string, said: string) => {
    setError(null)
    try { await post(path, {}); setNote(said); await load() } catch (e) { setError(e) }
  }
  const newest = data.runs.find((r) => r.status === 'ok')

  return (
    <div className={ui.page}>
      <PageHeader title="Backups"
        intro={`A copy of everything (members, giving, accounts, files) is made every night at ${setup.time} and the newest ${setup.keep} stay on the server. Each is encrypted with the backup passphrase.`}
        actions={<>
          <Button appearance="primary" disabled={!ready || busy} onClick={() => void start('/api/backups', 'The backup is being made. This page updates when it is done.')}>Back up now</Button>
          <Button disabled={!ready || !newest || busy} onClick={() => void start('/api/backups/check', 'The newest backup is being checked by restoring it into a scratch database.')}>Check the newest</Button>
        </>} />
      {!setup.passphrase_set && (
        <MessageBar intent="error" layout="multiline"><MessageBarBody><MessageBarTitle>No backup passphrase yet</MessageBarTitle>
          No backup can be made until one is set. On the server, run <code>php artisan zoe:backup:key</code>, write the passphrase down and keep it away from the server: without it no backup can be restored.</MessageBarBody></MessageBar>
      )}
      {!setup.tools && (
        <MessageBar intent="error" layout="multiline"><MessageBarBody><MessageBarTitle>PostgreSQL's backup tools were not found</MessageBarTitle>
          Set <code>BACKUP_PG_BIN</code> in the server's <code>.env</code> to the folder holding pg_dump (on Windows usually <code>C:\Program Files\PostgreSQL\17\bin</code>).</MessageBarBody></MessageBar>
      )}
      {note && <MessageBar intent="info"><MessageBarBody>{note}</MessageBarBody></MessageBar>}
      <ErrorBar error={error} />
      <div className={ui.card}>
        {data.runs.length === 0 ? <p>No backups yet. {ready ? 'The first is made tonight, or now with Back up now.' : ''}</p> : (
          <Table size="small" className={ui.wide}>
            <TableHeader><TableRow>
              <TableHeaderCell style={{ width: 170 }}>When</TableHeaderCell><TableHeaderCell style={{ width: 110 }}>Status</TableHeaderCell>
              <TableHeaderCell style={{ width: 90 }}>Size</TableHeaderCell><TableHeaderCell>Asked for by</TableHeaderCell><TableHeaderCell>Last check</TableHeaderCell><TableHeaderCell style={{ width: 110 }} />
            </TableRow></TableHeader>
            <TableBody>{data.runs.map((r) => (
              <TableRow key={r.id}>
                <TableCell>{when(r.started_at)}</TableCell>
                <TableCell><Badge appearance="tint" color={STATUS[r.status][1]}>{STATUS[r.status][0]}</Badge></TableCell>
                <TableCell>{size(r.size_bytes)}</TableCell>
                <TableCell>{r.started_by}{r.status === 'ok' && !!r.copies?.length && <div>Copied to {r.copies.filter((c) => c.ok).length} of {r.copies.length} {r.copies.length === 1 ? 'place' : 'places'}</div>}
                  {r.error && <div style={{ whiteSpace: 'normal' }}>{r.error}</div>}</TableCell>
                <TableCell style={{ whiteSpace: 'normal' }}>{r.verified_at ? <><Badge appearance="tint" color={r.verify_ok ? 'success' : 'danger'}>{r.verify_ok ? 'Passed' : 'Problem'}</Badge> {when(r.verified_at)}: {r.verify_result}</> : '—'}</TableCell>
                <TableCell>{r.on_server ? <Button size="small" as="a" href={`/api/backups/${r.id}/download`}>Download</Button> : r.status === 'ok' ? 'No longer on the server' : null}</TableCell>
              </TableRow>
            ))}</TableBody>
          </Table>
        )}
      </div>
      <Places places={data.destinations ?? []} types={data.types ?? []} onEdit={setDraft} onRemoved={load} onError={setError} />
      {draft && <PlaceDialog draft={draft} types={data.types ?? []} onChange={setDraft} onClose={() => setDraft(null)} onSaved={load} />}
      <p>A backup stays encrypted wherever it is copied or downloaded, so a copy on a USB drive, in cloud storage or on another computer is safe; keep one away from the building. To put a backup back, see the installation guide (it is done on the server and replaces everything entered since).</p>
    </div>
  )
}

/** The places each backup is copied to after it is made (off-site copies, free in Zoe). */
function Places({ places, types, onEdit, onRemoved, onError }: { places: Place[]; types: PlaceType[]; onEdit: (d: Draft) => void; onRemoved: () => Promise<void>; onError: (e: unknown) => void }) {
  const ui = useUi()
  const label = (type: string) => types.find((t) => t.type === type)?.label ?? type
  const blank = (): Draft => ({ id: null, name: '', type: 'folder', keep: '14', is_active: true, config: {} })
  const remove = async (p: Place) => {
    if (!window.confirm(`Stop copying backups to ${p.name}? The copies already there stay.`)) return
    try { await del(`/api/backups/destinations/${p.id}`); await onRemoved() } catch (e) { onError(e) }
  }
  return (
    <div className={ui.card}>
      <h2>Copies away from the server</h2>
      <p>After each backup is made, a copy goes to every place listed here, and each place keeps its newest copies. A fire, theft or broken disk at the server then loses nothing.</p>
      {places.length > 0 && (
        <Table size="small" className={ui.wide}>
          <TableHeader><TableRow>
            <TableHeaderCell>Place</TableHeaderCell><TableHeaderCell>Kind</TableHeaderCell><TableHeaderCell style={{ width: 80 }}>Keeps</TableHeaderCell>
            <TableHeaderCell>Last copy</TableHeaderCell><TableHeaderCell style={{ width: 170 }} />
          </TableRow></TableHeader>
          <TableBody>{places.map((p) => (
            <TableRow key={p.id}>
              <TableCell>{p.name}{!p.is_active && <> <Badge appearance="tint" color="subtle">Off</Badge></>}</TableCell>
              <TableCell>{label(p.type)}</TableCell>
              <TableCell>{p.keep}</TableCell>
              <TableCell style={{ whiteSpace: 'normal' }}>{p.last_error ? <><Badge appearance="tint" color="danger">Failed</Badge> {p.last_error}</> : when(p.last_ok_at)}</TableCell>
              <TableCell>
                <Button size="small" onClick={() => onEdit({ id: p.id, name: p.name, type: p.type, keep: String(p.keep), is_active: p.is_active,
                  config: Object.fromEntries(Object.entries(p.config).map(([k, v]) => [k, v === '••••' ? '' : v])) })}>Change</Button>{' '}
                <Button size="small" onClick={() => void remove(p)}>Remove</Button>
              </TableCell>
            </TableRow>
          ))}</TableBody>
        </Table>
      )}
      <div><Button onClick={() => onEdit(blank())}>Add a place</Button></div>
    </div>
  )
}

function PlaceDialog({ draft, types, onChange, onClose, onSaved }: { draft: Draft; types: PlaceType[]; onChange: (d: Draft) => void; onClose: () => void; onSaved: () => Promise<void> }) {
  const type = types.find((t) => t.type === draft.type)
  const save = async () => {
    const body = { name: draft.name, type: draft.type, keep: Number(draft.keep), is_active: draft.is_active, config: draft.config }
    if (draft.id) await put(`/api/backups/destinations/${draft.id}`, body)
    else await post('/api/backups/destinations', body)
    await onSaved()
  }
  return (
    <FormDialog open title={draft.id ? `Change ${draft.name}` : 'Add a place for copies'} submit="Test and save" onClose={onClose} onSubmit={save}>
      <p>A small test file is written there and removed before the place is saved.</p>
      <Field label="Name" required hint='e.g. "USB drive" or "Backblaze"'><Input value={draft.name} onChange={(_, d) => onChange({ ...draft, name: d.value })} /></Field>
      <Field label="Kind of place" required>
        <Dropdown value={type?.label ?? ''} selectedOptions={[draft.type]} onOptionSelect={(_, d) => d.optionValue && onChange({ ...draft, type: d.optionValue, config: {} })}>
          {types.map((t) => <Option key={t.type} value={t.type}>{t.label}</Option>)}
        </Dropdown>
      </Field>
      {type?.fields.map((f) => (
        <Field key={f.key} label={f.label} hint={f.secret && draft.id ? 'Leave empty to keep the saved one.' : undefined}>
          <Input type={f.secret ? 'password' : 'text'} value={draft.config[f.key] ?? ''} autoComplete="off"
            onChange={(_, d) => onChange({ ...draft, config: { ...draft.config, [f.key]: d.value } })} />
        </Field>
      ))}
      <Field label="Copies kept there" required><Input type="number" min={1} max={365} value={draft.keep} onChange={(_, d) => onChange({ ...draft, keep: d.value })} /></Field>
      <Switch label="Copy backups here" checked={draft.is_active} onChange={(_, d) => onChange({ ...draft, is_active: d.checked })} />
    </FormDialog>
  )
}
