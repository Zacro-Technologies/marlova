import { Activity, ArrowRight, Check, ChevronRight, Download, Fingerprint, Goal, Hand, Info, KeyRound, Lock, LogOut, Mail, Ruler, Scale, ShieldCheck, Sparkles, Trash2, UserRound } from 'lucide-react'
import { useState, type FormEvent } from 'react'
import { NavLink, Navigate, useNavigate, useParams } from 'react-router-dom'
import { Button, Card, Field, Input, Notice, PageHeader, Select } from '../components/UI'
import { clearImages } from '../lib/db'
import { getLocalDate, recommendGoals } from '../lib/nutrition'
import { useMarlovaStore } from '../store'
import type { ActivityLevel, SexForEnergy, UnitSystem } from '../types'

const settingsNav = [
  { id: 'profile', label: 'Profile', icon: UserRound },
  { id: 'goals', label: 'Nutrition goals', icon: Goal },
  { id: 'hand', label: 'Hand measurements', icon: Hand },
  { id: 'privacy', label: 'Privacy & data', icon: ShieldCheck },
  { id: 'account', label: 'Account', icon: KeyRound },
]

export function SettingsPage() {
  const { section = 'profile' } = useParams()
  if (!settingsNav.some((item) => item.id === section)) return <Navigate to="/settings/profile" replace />
  return <div className="page settings-page"><PageHeader eyebrow="Make Marlova yours" title="Settings" description="Manage your profile, targets, privacy, and account." /><div className="settings-layout"><aside className="settings-nav">{settingsNav.map(({ id, label, icon: Icon }) => <NavLink key={id} to={`/settings/${id}`}><Icon /><span>{label}</span><ChevronRight /></NavLink>)}</aside><main>{section === 'profile' ? <ProfileSettings /> : section === 'goals' ? <GoalSettings /> : section === 'hand' ? <HandSettings /> : section === 'privacy' ? <PrivacySettings /> : <AccountSettings />}</main></div></div>
}

function SettingsHeader({ icon: Icon, title, description }: { icon: typeof UserRound; title: string; description: string }) {
  return <header className="settings-section-header"><span><Icon /></span><div><h2>{title}</h2><p>{description}</p></div></header>
}

function ProfileSettings() {
  const profile = useMarlovaStore((state) => state.profile)
  const saveProfile = useMarlovaStore((state) => state.saveProfile)
  const setOnboardingStep = useMarlovaStore((state) => state.setOnboardingStep)
  const [saved, setSaved] = useState(false)
  const [birth, setBirth] = useState(profile?.dateOfBirth ?? '')
  const [sex, setSex] = useState<SexForEnergy>(profile?.sexForEnergy ?? 'female')
  const [height, setHeight] = useState(String(profile?.heightCm ?? ''))
  const [weight, setWeight] = useState(String(profile?.weightKg ?? ''))
  const [activity, setActivity] = useState<ActivityLevel>(profile?.activityLevel ?? 'moderate')
  const [units, setUnits] = useState<UnitSystem>(profile?.preferredUnits ?? 'metric')
  const [saving, setSaving] = useState(false)
  if (!profile) return null
  const submit = async (event: FormEvent) => { event.preventDefault(); setSaving(true); try { await saveProfile({ ...profile, dateOfBirth: birth, sexForEnergy: sex, heightCm: Number(height), weightKg: Number(weight), activityLevel: activity, preferredUnits: units }); await setOnboardingStep('completed'); setSaved(true) } finally { setSaving(false) } }
  return <Card className="settings-card"><SettingsHeader icon={UserRound} title="Profile" description="Details used for deterministic nutrition recommendations." />{saved ? <Notice tone="success">Profile updated. Existing manual goals were not overwritten.</Notice> : null}<form onSubmit={submit}><div className="form-grid"><Field label="Birthday"><Input type="date" value={birth} onChange={(event) => setBirth(event.target.value)} /></Field><Field label="Energy equation"><Select value={sex} onChange={(event) => setSex(event.target.value as SexForEnergy)}><option value="female">Female equation</option><option value="male">Male equation</option></Select></Field><Field label="Height (cm)"><div className="input-with-suffix"><Ruler /><Input type="number" value={height} onChange={(event) => setHeight(event.target.value)} /><span>cm</span></div></Field><Field label="Weight (kg)"><div className="input-with-suffix"><Scale /><Input type="number" value={weight} onChange={(event) => setWeight(event.target.value)} /><span>kg</span></div></Field><Field label="Activity level"><Select value={activity} onChange={(event) => setActivity(event.target.value as ActivityLevel)}><option value="low">Low</option><option value="moderate">Moderate</option><option value="high">High</option></Select></Field><Field label="Preferred units"><Select value={units} onChange={(event) => setUnits(event.target.value as UnitSystem)}><option value="metric">Metric</option><option value="imperial">Imperial</option></Select></Field></div><Notice><Info /> Changing your profile does not silently replace a manual goal. Use “Regenerate” under Nutrition goals when you want a new suggestion.</Notice><div className="settings-save"><Button type="submit" loading={saving} disabled={saving}>Save changes <Check /></Button></div></form></Card>
}

function GoalSettings() {
  const profile = useMarlovaStore((state) => state.profile)
  const goals = useMarlovaStore((state) => state.goals)
  const saveGoals = useMarlovaStore((state) => state.saveGoals)
  const setOnboardingStep = useMarlovaStore((state) => state.setOnboardingStep)
  const [values, setValues] = useState({ calories: String(goals?.baseCalories ?? ''), protein: String(goals?.proteinG ?? ''), carbs: String(goals?.carbohydratesG ?? ''), fat: String(goals?.fatG ?? '') })
  const [macros, setMacros] = useState(goals?.proteinG !== null)
  const [saved, setSaved] = useState(false)
  const [saving, setSaving] = useState(false)
  if (!profile || !goals) return null
  const regenerate = () => { const next = recommendGoals(profile); setValues({ calories: String(next.baseCalories), protein: String(next.proteinG), carbs: String(next.carbohydratesG), fat: String(next.fatG) }) }
  const submit = async (event: FormEvent) => { event.preventDefault(); setSaving(true); try { await saveGoals({ ...goals, id: crypto.randomUUID(), baseCalories: Number(values.calories), proteinG: macros ? Number(values.protein) : null, carbohydratesG: macros ? Number(values.carbs) : null, fatG: macros ? Number(values.fat) : null, source: 'manual', effectiveFrom: getLocalDate() }); await setOnboardingStep('completed'); setSaved(true) } finally { setSaving(false) } }
  return <Card className="settings-card"><SettingsHeader icon={Goal} title="Nutrition goals" description="Edit targets or regenerate a starting recommendation." />{saved ? <Notice tone="success">Your new targets are active from today.</Notice> : null}<div className="settings-recommend"><Sparkles /><div><strong>Formula: Mifflin–St Jeor v1</strong><p>Uses your current profile and selected activity level.</p></div><Button variant="secondary" size="sm" onClick={regenerate}>Regenerate</Button></div><form onSubmit={submit}><Field label="Daily calorie target"><div className="goal-input goal-input--calories"><Input type="number" value={values.calories} onChange={(event) => setValues({ ...values, calories: event.target.value })} /><span>kcal</span></div></Field><div className="macro-toggle"><div><strong>Track macronutrients</strong><p>Turn off for a calories-only dashboard.</p></div><label className="switch"><input type="checkbox" checked={macros} onChange={(event) => setMacros(event.target.checked)} /><span /></label></div>{macros ? <div className="goal-macros"><Field label="Protein"><div className="goal-input"><Input type="number" value={values.protein} onChange={(event) => setValues({ ...values, protein: event.target.value })} /><span>g</span></div></Field><Field label="Carbohydrates"><div className="goal-input"><Input type="number" value={values.carbs} onChange={(event) => setValues({ ...values, carbs: event.target.value })} /><span>g</span></div></Field><Field label="Fat"><div className="goal-input"><Input type="number" value={values.fat} onChange={(event) => setValues({ ...values, fat: event.target.value })} /><span>g</span></div></Field></div> : null}<Notice>Activity only adjusts calories in the MVP; macro goals stay fixed.</Notice><div className="settings-save"><Button type="submit" loading={saving} disabled={saving}>Save goals <Check /></Button></div></form></Card>
}

function HandSettings() {
  const profile = useMarlovaStore((state) => state.profile)
  const saveHand = useMarlovaStore((state) => state.saveHand)
  const setOnboardingStep = useMarlovaStore((state) => state.setOnboardingStep)
  const [length, setLength] = useState(String(profile?.handLengthMm ? profile.handLengthMm / 10 : ''))
  const [width, setWidth] = useState(String(profile?.palmWidthMm ? profile.palmWidthMm / 10 : ''))
  const [saved, setSaved] = useState(false)
  const [saving, setSaving] = useState(false)
  if (!profile) return null
  const submit = async (event: FormEvent) => { event.preventDefault(); setSaving(true); try { await saveHand({ handLengthMm: length ? Number(length) * 10 : null, palmWidthMm: width ? Number(width) * 10 : null, handSetupSkipped: !length || !width }); await setOnboardingStep('completed'); setSaved(true) } finally { setSaving(false) } }
  return <Card className="settings-card"><SettingsHeader icon={Hand} title="Hand measurements" description="Optional reference copied into future analysis snapshots." />{saved ? <Notice tone="success">Hand reference updated.</Notice> : null}<div className="settings-hand"><div className="settings-hand__art"><Fingerprint /><span>Measure straight lines</span></div><form onSubmit={submit}><Field label="Hand length"><div className="input-with-suffix"><Input type="number" step="0.1" value={length} onChange={(event) => setLength(event.target.value)} /><span>cm</span></div></Field><Field label="Palm width"><div className="input-with-suffix"><Input type="number" step="0.1" value={width} onChange={(event) => setWidth(event.target.value)} /><span>cm</span></div></Field><Notice>From wrist crease to middle fingertip; palm at the widest section excluding the thumb.</Notice><div className="settings-save"><Button type="button" variant="ghost" onClick={() => { setLength(''); setWidth('') }}>Clear</Button><Button type="submit" loading={saving} disabled={saving}>Save measurements <Check /></Button></div></form></div></Card>
}

function PrivacySettings() {
  const state = useMarlovaStore()
  const exportData = async () => {
    const payload = JSON.stringify(await state.exportAccount(), null, 2)
    const url = URL.createObjectURL(new Blob([payload], { type: 'application/json' }))
    const anchor = document.createElement('a'); anchor.href = url; anchor.download = `marlova-export-${getLocalDate()}.json`; anchor.click(); URL.revokeObjectURL(url)
  }
  return <Card className="settings-card"><SettingsHeader icon={ShieldCheck} title="Privacy & data" description="Understand, export, and control the data used by Marlova." /><div className="privacy-panels"><div><span><Lock /></span><div><strong>Private meal images</strong><p>{state.runtimeMode === 'demo' ? 'Demo images remain only in this browser’s IndexedDB.' : 'Processed images are uploaded to the private storage configured for the Marlova API.'}</p></div></div><div><span><Sparkles /></span><div><strong>AI analysis</strong><p>Production uses a paid Gemini project. Only the meal image and relevant context are sent, never your email or unrelated profile fields.</p></div></div><div><span><Activity /></span><div><strong>Privacy-minded analytics</strong><p>Images, full descriptions, email, and exact body measurements are excluded from general product analytics.</p></div></div></div><div className="privacy-action"><div><Download /><span><strong>Download your data</strong><p>Export your structured profile, goals, meals, analyses, and activities as JSON.</p></span></div><Button variant="secondary" onClick={() => void exportData()}>Download export</Button></div><Notice>Saved images stay until you delete the image, meal, or account. Unsaved drafts expire after 24 hours in production.</Notice></Card>
}

function AccountSettings() {
  const navigate = useNavigate()
  const account = useMarlovaStore((state) => state.account)
  const logout = useMarlovaStore((state) => state.logout)
  const deleteAccount = useMarlovaStore((state) => state.deleteAccount)
  const runtimeMode = useMarlovaStore((state) => state.runtimeMode)
  const [confirming, setConfirming] = useState(false)
  const [password, setPassword] = useState('')
  const [removing, setRemoving] = useState(false)
  const [error, setError] = useState('')
  const remove = async () => { setRemoving(true); setError(''); try { await deleteAccount(password); await clearImages(); navigate('/welcome') } catch (reason) { setError(reason instanceof Error ? reason.message : 'The account could not be deleted.'); setRemoving(false) } }
  return <Card className="settings-card"><SettingsHeader icon={KeyRound} title="Account" description="Sign-in details, active session, and account lifecycle." /><div className="account-rows"><div><Mail /><span><small>Email address</small><strong>{account?.email}</strong></span><b>{account?.emailVerified ? 'Verified' : 'Pending verification'}</b></div><div><KeyRound /><span><small>Password</small><strong>••••••••••••</strong></span><Button variant="ghost" size="sm">Change</Button></div><div><LogOut /><span><small>Session</small><strong>This browser</strong></span><Button variant="secondary" size="sm" onClick={() => { void logout().then(() => navigate('/login')) }}>Log out</Button></div></div><div className="account-links"><a href="#terms">Terms of service <ArrowRight /></a><a href="#privacy">Privacy notice <ArrowRight /></a><a href="mailto:support@marlova.app">Contact support <ArrowRight /></a></div><div className="danger-zone"><div><Trash2 /><span><strong>Delete account</strong><p>Permanently removes active profile, goals, meals, activities, drafts, sessions, and stored images. Backup retention is disclosed separately.</p></span></div>{confirming ? <div className="delete-confirm">{error ? <Notice tone="danger">{error}</Notice> : <Notice tone="danger">This cannot be undone. Confirm that you want to delete all active account data.</Notice>}{runtimeMode === 'api' ? <Field label="Current password" required><Input type="password" autoComplete="current-password" value={password} onChange={(event) => setPassword(event.target.value)} /></Field> : null}<Button variant="ghost" onClick={() => setConfirming(false)}>Cancel</Button><Button variant="danger" loading={removing} disabled={removing || (runtimeMode === 'api' && !password)} onClick={() => void remove()}>Yes, delete my account</Button></div> : <Button variant="danger" onClick={() => setConfirming(true)}>Delete account</Button>}</div></Card>
}
