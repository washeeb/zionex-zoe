import { Button, Field, Input, MessageBar, MessageBarBody, Radio, RadioGroup, Select, Switch, Textarea } from '@fluentui/react-components'
import { Card } from '@washeeb/zionex-office-ui'
import { useEffect, useState } from 'react'
import { get, put, post } from '../../api'
import { ErrorBar, Loading, PageHeader, useUi } from '../../components/ui'

type Settings = {
  sms_provider: string | null; sms_sender: string | null; country_code: string; audience_rule: string; ready: boolean
  providers: Record<string, string>; keys: Record<string, Record<string, { label: string; saved: string | null }>>
  audience_rules: Record<string, string>; email_ready: boolean; mail_from: string | null; whatsapp: WhatsAppRow
  credit: { sms: number; whatsapp: number; sender: string | null; at: string } | null
}
type WhatsAppRow = {
  ready: boolean; via: 'own' | 'synclytics'; own_ready: boolean; reports: boolean; webhook_url: string; verify_token: string | null
  fields: Record<string, { label: string; secret: boolean; value: string; saved: string | null }>
}

/** Where each provider keeps what this page asks for, and what to know about it. */
const HELP: Record<string, string> = {
  hubtel: 'From the Hubtel business account: SMS → API keys (Client ID and secret). Hubtel only answers servers whose internet (IP) address is on the account\'s allow-list: add this server\'s address there.',
  arkesel: 'From the Arkesel dashboard: SMS API → API key. The sender name must be approved in Sender ID Management first.',
  mnotify: 'From the BMS (mNotify) dashboard: API key. This way only reaches numbers in Ghana, Senegal, Côte d\'Ivoire and the account\'s own country.',
  twilio: 'From the Twilio console: Account SID and Auth token. The sender is a Twilio number (+…), a Messaging Service (MG…), or an approved sender name.',
  synclytics: 'Paid from the SMS credit the church bought from SyncLytics: no provider account of your own. Each part of an SMS uses one credit. Your sender name is used once SyncLytics has had it approved; until then messages come from SyncLytics\' name.',
}

/** The church's SMS provider and its keys, the country for local numbers, and who gets messages. */
export function MessageSettingsPage() {
  const ui = useUi()
  const [s, setS] = useState<Settings | null>(null)
  const [error, setError] = useState<unknown>(null)
  const [d, setD] = useState({ sms_provider: '', sms_sender: '', country_code: '233', audience_rule: 'not_refused' })
  const [keys, setKeys] = useState<Record<string, string>>({})
  const [saved, setSaved] = useState(false)
  const [busy, setBusy] = useState(false)
  const load = (x: Settings) => {
    setS(x)
    setD({ sms_provider: x.sms_provider ?? '', sms_sender: x.sms_sender ?? '', country_code: x.country_code, audience_rule: x.audience_rule })
    setKeys({})
  }
  useEffect(() => { get<Settings>('/api/message-settings').then(load).catch(setError) }, [])
  if (!s) return error ? <div className={ui.page}><ErrorBar error={error} /></div> : <Loading />
  const fields = d.sms_provider ? s.keys[d.sms_provider] ?? {} : {}
  const save = async () => {
    setBusy(true)
    setError(null)
    setSaved(false)
    try {
      load(await put<Settings>('/api/message-settings', { ...d, sms_provider: d.sms_provider || null, keys }))
      setSaved(true)
    } catch (e) {
      setError(e)
    } finally {
      setBusy(false)
    }
  }
  return (
    <div className={ui.page}>
      <PageHeader title="Message settings" intro="The SMS provider and WhatsApp account the church pays for messages, who gets them, and the reminders sent by themselves. The keys are kept encrypted and never shown again." />
      <Card title="SMS provider">
        <div className={ui.form}>
          <Field label="Provider">
            <Select value={d.sms_provider} onChange={(_, x) => setD({ ...d, sms_provider: x.value })}>
              <option value="">None: no SMS</option>
              {Object.entries(s.providers).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
            </Select>
          </Field>
          {d.sms_provider && (
            <>
              <p className={ui.muted} style={{ margin: 0 }}>{HELP[d.sms_provider]}</p>
              {Object.entries(fields).map(([k, f]) => (
                <Field key={k} label={f.label} required={!f.saved} hint={f.saved ? `Saved (${f.saved}). Leave empty to keep it.` : undefined}>
                  <Input type="password" autoComplete="off" value={keys[k] ?? ''} onChange={(_, x) => setKeys({ ...keys, [k]: x.value })} />
                </Field>
              ))}
              {d.sms_provider === 'synclytics' && s.credit && (
                <p style={{ margin: 0 }}>Credit left at the last licence check-in: {s.credit.sms} SMS. Messages now come from "{s.credit.sender ?? 'SyncLytics'}".</p>
              )}
              <Field label="Sender name" required hint="What people see the SMS come from: up to 11 letters and digits, approved by the provider.">
                <Input value={d.sms_sender} onChange={(_, x) => setD({ ...d, sms_sender: x.value })} maxLength={d.sms_provider === 'twilio' ? 34 : 11} />
              </Field>
            </>
          )}
          <Field label="Country code" hint="For numbers written the local way (024…): 233 is Ghana.">
            <Input value={d.country_code} onChange={(_, x) => setD({ ...d, country_code: x.value })} maxLength={4} style={{ maxWidth: '8rem' }} />
          </Field>
        </div>
      </Card>
      <Card title="Who gets messages">
        <RadioGroup value={d.audience_rule} onChange={(_, x) => setD({ ...d, audience_rule: x.value })}>
          {Object.entries(s.audience_rules).map(([k, v]) => <Radio key={k} value={k} label={v} />)}
        </RadioGroup>
        <p className={ui.muted}>Members who said no to messages (on their record) never get one, and neither do numbers on the stop list.</p>
      </Card>
      <ErrorBar error={error} />
      {saved && <MessageBar intent="success"><MessageBarBody>Saved.</MessageBarBody></MessageBar>}
      <div className={ui.row}><Button appearance="primary" disabledFocusable={busy} onClick={() => void save()}>{busy ? 'Working…' : 'Save'}</Button></div>
      {s.ready && <Check provider={s.providers[s.sms_provider ?? ''] ?? 'The provider'} />}
      <WhatsAppCard w={s.whatsapp} credit={s.credit?.whatsapp ?? null} onSaved={(x) => setS({ ...s, whatsapp: x.whatsapp })} />
      <ReminderCards smsReady={s.ready} whatsappReady={s.whatsapp.ready} />
      <Card title="E-mail">
        <p style={{ margin: 0 }}>{s.email_ready
          ? `E-mails go out from ${s.mail_from ?? 'the server\'s address'}, with the church's name, and replies go to the church's e-mail address (Church details).`
          : 'E-mail is not set up on this server: e-mails are only written to its log. Whoever runs the server fills in the mail settings (MAIL_ in the server\'s .env file).'}</p>
      </Card>
    </div>
  )
}

/** The church's own WhatsApp Business account (free in Zoe; Meta charges the church per conversation). */
function WhatsAppCard({ w, credit, onSaved }: { w: WhatsAppRow; credit: number | null; onSaved: (s: Settings) => void }) {
  const ui = useUi()
  const plain = Object.fromEntries(Object.entries(w.fields).map(([k, f]) => [k, f.value]))
  const [d, setD] = useState<Record<string, string>>(plain)
  const [error, setError] = useState<unknown>(null)
  const [note, setNote] = useState<string | null>(null)
  const [number, setNumber] = useState('')
  const [via, setVia] = useState<'own' | 'synclytics'>(w.via)
  const [busy, setBusy] = useState(false)
  const run = async (f: () => Promise<string>) => {
    setBusy(true)
    setError(null)
    setNote(null)
    try { setNote(await f()) } catch (e) { setError(e) } finally { setBusy(false) }
  }
  const save = (off = false) => run(async () => {
    const x = await put<Settings>('/api/message-settings/whatsapp', off ? { off: true } : via === 'synclytics' ? { via } : { ...d, via })
    onSaved(x)
    setD(Object.fromEntries(Object.entries(x.whatsapp.fields).map(([k, f]) => [k, f.value])))
    return off ? 'WhatsApp is switched off.' : 'Saved.'
  })
  return (
    <Card title="WhatsApp">
      <div className={ui.form}>
        <p className={ui.muted} style={{ margin: 0 }}>
          Through the church's own WhatsApp Business account (Meta's WhatsApp Cloud API). Zoe charges nothing for it; Meta bills the church for each
          conversation it starts. Messages go out with one approved template whose text is just {'{{1}}'}: Zoe fills in the message.
        </p>
        {credit !== null && (
          <RadioGroup value={via} onChange={(_, x) => setVia(x.value as 'own' | 'synclytics')}>
            <Radio value="own" label="The church's own WhatsApp Business account" />
            <Radio value="synclytics" label={`SyncLytics credit (${credit} WhatsApp messages left): sent from SyncLytics' number, with the church's name first`} />
          </RadioGroup>
        )}
        {via === 'own' && Object.entries(w.fields).map(([k, f]) => (
          <Field key={k} label={f.label} required={k !== 'app_secret' && k !== 'language' && !f.saved}
            hint={f.saved ? `Saved (${f.saved}). Leave empty to keep it.` : k === 'app_secret' ? 'Needed for delivery reports and STOP replies.' : undefined}>
            <Input type={f.secret ? 'password' : 'text'} autoComplete="off" value={d[k] ?? ''} onChange={(_, x) => setD({ ...d, [k]: x.value })} />
          </Field>
        ))}
        {via === 'own' && w.ready && w.verify_token && (
          <>
            <p className={ui.muted} style={{ margin: 0 }}>
              In Meta's app, under WhatsApp → Configuration → Webhook, enter this address and verify token, then subscribe to "messages".
              Reports only arrive when this server is reachable from the internet over https.
            </p>
            <Field label="Webhook address"><Input readOnly value={w.webhook_url} /></Field>
            <Field label="Verify token"><Input readOnly value={w.verify_token} /></Field>
            {!w.reports && <MessageBar intent="warning"><MessageBarBody>Without the app secret, messages show as sent but never as delivered, and STOP replies are not seen.</MessageBarBody></MessageBar>}
          </>
        )}
        <ErrorBar error={error} />
        {note && <MessageBar intent="success"><MessageBarBody>{note}</MessageBarBody></MessageBar>}
        <div className={ui.row}>
          <Button appearance="primary" disabledFocusable={busy} onClick={() => void save()}>Save WhatsApp</Button>
          {w.ready && <Button disabledFocusable={busy} onClick={() => void save(true)}>Switch WhatsApp off</Button>}
        </div>
        {w.ready && (
          <div className={ui.row} style={{ alignItems: 'end' }}>
            <Field label="Send a test WhatsApp message to"><Input type="tel" value={number} onChange={(_, x) => setNumber(x.value)} placeholder="024 000 0000" /></Field>
            <Button disabled={!number.trim() || busy} onClick={() => void run(async () => (await post<{ result: string }>('/api/message-settings/whatsapp/test', { number })).result)}>Send a test</Button>
          </div>
        )}
      </div>
    </Card>
  )
}

function Check({ provider }: { provider: string }) {
  const ui = useUi()
  const [number, setNumber] = useState('')
  const [result, setResult] = useState<string | null>(null)
  const [error, setError] = useState<unknown>(null)
  const run = async (f: () => Promise<string>) => {
    setResult(null)
    setError(null)
    try { setResult(await f()) } catch (e) { setError(e) }
  }
  return (
    <Card title="Check it works">
      <div className={ui.form}>
        <div className={ui.row} style={{ alignItems: 'end' }}>
          <Field label="Send a test SMS to"><Input type="tel" value={number} onChange={(_, x) => setNumber(x.value)} placeholder="024 000 0000" /></Field>
          <Button disabled={!number.trim()} onClick={() => void run(async () => (await post<{ result: string }>('/api/message-settings/test', { number })).result)}>Send a test</Button>
          <Button onClick={() => void run(async () => `${provider}: ${(await get<{ balance: string }>('/api/message-settings/balance')).balance}`)}>Check the credit</Button>
        </div>
        <ErrorBar error={error} />
        {result && <MessageBar intent="success"><MessageBarBody>{result}</MessageBarBody></MessageBar>}
      </div>
    </Card>
  )
}

type Reminder = { kind: string; name: string; about: string; is_on: boolean; channel: 'sms' | 'whatsapp' | 'email'; days_before: number; send_time: string; body: string; last_run_on: string | null }

/** Rota, event and birthday reminders: each switched on by itself, written by the system each day at the set time. */
function ReminderCards({ smsReady, whatsappReady }: { smsReady: boolean; whatsappReady: boolean }) {
  const [data, setData] = useState<{ rows: Reminder[]; marks: Record<string, string[]> } | null>(null)
  const [tick, setTick] = useState(0)
  useEffect(() => { get<{ rows: Reminder[]; marks: Record<string, string[]> }>('/api/message-reminders').then(setData).catch(() => setData(null)) }, [tick])
  if (!data) return null
  return <>{data.rows.map((r) => <ReminderCard key={`${r.kind}-${tick}`} r={r} marks={data.marks[r.kind] ?? []} smsReady={smsReady} whatsappReady={whatsappReady} onSaved={() => setTick((x) => x + 1)} />)}</>
}

function ReminderCard({ r, marks, smsReady, whatsappReady, onSaved }: { r: Reminder; marks: string[]; smsReady: boolean; whatsappReady: boolean; onSaved: () => void }) {
  const ui = useUi()
  // Without an SMS provider, a reminder that is still off starts as an e-mail.
  const [d, setD] = useState(() => (!smsReady && !r.is_on && r.channel === 'sms' ? { ...r, channel: 'email' as const } : r))
  const [error, setError] = useState<unknown>(null)
  const [saved, setSaved] = useState(false)
  const save = async () => {
    setError(null)
    setSaved(false)
    try {
      await put(`/api/message-reminders/${r.kind}`, { is_on: d.is_on, channel: d.channel, days_before: d.days_before, send_time: d.send_time, body: d.body })
      setSaved(true)
      onSaved()
    } catch (e) { setError(e) }
  }
  const fills = ['{first_name}', '{name}', '{assembly}', '{church}', ...marks].join(', ')
  return (
    <Card title={r.name}>
      <div className={ui.form}>
        <p className={ui.muted} style={{ margin: 0 }}>{r.about}{r.last_run_on ? ` Last written on ${r.last_run_on}.` : ''}</p>
        <Switch label={d.is_on ? 'On' : 'Off'} checked={d.is_on} onChange={(_, x) => setD({ ...d, is_on: x.checked })} />
        <div className={ui.row}>
          <Field label="By">
            <Select value={d.channel} onChange={(_, x) => setD({ ...d, channel: x.value as Reminder['channel'] })}>
              <option value="sms" disabled={!smsReady}>SMS</option><option value="whatsapp" disabled={!whatsappReady}>WhatsApp</option><option value="email">E-mail</option>
            </Select>
          </Field>
          {r.kind !== 'birthday' && (
            <Field label="Days before"><Input type="number" min={0} max={14} value={String(d.days_before)} onChange={(_, x) => setD({ ...d, days_before: Number(x.value) })} style={{ maxWidth: '7rem' }} /></Field>
          )}
          <Field label="At"><Input type="time" value={d.send_time} onChange={(_, x) => setD({ ...d, send_time: x.value })} /></Field>
        </div>
        <Field label="Wording" hint={`Filled in for each person: ${fills}.`}>
          <Textarea value={d.body} onChange={(_, x) => setD({ ...d, body: x.value })} rows={3} maxLength={640} />
        </Field>
        <ErrorBar error={error} />
        {saved && <MessageBar intent="success"><MessageBarBody>Saved.</MessageBarBody></MessageBar>}
        <div className={ui.row}><Button onClick={() => void save()}>Save</Button></div>
      </div>
    </Card>
  )
}
