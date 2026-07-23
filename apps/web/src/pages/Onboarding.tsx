import { ArrowLeft, ArrowRight, Camera, Check, ChefHat, Hand, Lightbulb, PackageSearch, Ruler, Scale, ScanLine, Sparkles, Utensils } from 'lucide-react'
import { useMemo, useState, type FormEvent } from 'react'
import { Navigate, useNavigate } from 'react-router-dom'
import { Button, Card, Field, Input, Notice, Select, WizardProgress } from '../components/UI'
import { getLocalDate, recommendGoals } from '../lib/nutrition'
import { useMarlovaStore } from '../store'
import type { ActivityLevel, Goals, SexForEnergy, UnitSystem } from '../types'
import { ApiError } from '../api/client'

const onboardingLabels = ['About you', 'Your goals', 'Hand guide', 'Quick tips']

function OnboardingFrame({ step, children }: { step: number; children: React.ReactNode }) {
  return <div className="onboarding-page"><WizardProgress current={step} labels={onboardingLabels} />{children}</div>
}

function eighteenYearsAgo(): string {
  const date = new Date()
  date.setFullYear(date.getFullYear() - 18)
  return getLocalDate(date)
}

export function OnboardingProfile() {
  const navigate = useNavigate()
  const existing = useMarlovaStore((state) => state.profile)
  const saveProfile = useMarlovaStore((state) => state.saveProfile)
  const [units, setUnits] = useState<UnitSystem>(existing?.preferredUnits ?? 'metric')
  const [dateOfBirth, setDateOfBirth] = useState(existing?.dateOfBirth ?? '')
  const [sex, setSex] = useState<SexForEnergy>(existing?.sexForEnergy ?? 'female')
  const [height, setHeight] = useState(existing ? String(units === 'metric' ? existing.heightCm : Math.round(existing.heightCm / 2.54)) : '')
  const [weight, setWeight] = useState(existing ? String(units === 'metric' ? existing.weightKg : Math.round(existing.weightKg * 2.20462)) : '')
  const [activity, setActivity] = useState<ActivityLevel>(existing?.activityLevel ?? 'moderate')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const submit = async (event: FormEvent) => {
    event.preventDefault()
    const heightValue = Number(height)
    const weightValue = Number(weight)
    if (!dateOfBirth || dateOfBirth > eighteenYearsAgo()) return setError('You must be at least 18 years old to use Marlova.')
    const heightCm = units === 'metric' ? heightValue : heightValue * 2.54
    const weightKg = units === 'metric' ? weightValue : weightValue / 2.20462
    if (heightCm < 100 || heightCm > 250 || weightKg < 30 || weightKg > 350) return setError('Check that your height and weight are entered in the selected units.')
    setBusy(true)
    try {
      await saveProfile({
        dateOfBirth, sexForEnergy: sex, heightCm: Math.round(heightCm * 10) / 10, weightKg: Math.round(weightKg * 10) / 10,
        activityLevel: activity, preferredUnits: units, handLengthMm: existing?.handLengthMm ?? null,
        palmWidthMm: existing?.palmWidthMm ?? null, handSetupSkipped: existing?.handSetupSkipped ?? false,
        timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
      })
      navigate('/onboarding/goals')
    } catch (reason) { setError(reason instanceof ApiError ? reason.message : 'Your profile could not be saved.') } finally { setBusy(false) }
  }

  return (
    <OnboardingFrame step={1}>
      <div className="onboarding-heading"><span className="onboarding-heading__icon"><Sparkles /></span><p className="eyebrow">Let’s personalize Marlova</p><h1>A little about you</h1><p>These details create a practical starting estimate. You can change them later.</p></div>
      <Card className="onboarding-card"><form onSubmit={submit} className="form-grid" noValidate>
        {error ? <div className="form-grid__full"><Notice tone="danger">{error}</Notice></div> : null}
        <div className="form-grid__full"><span className="field__label">Preferred units</span><div className="segmented"><button type="button" className={units === 'metric' ? 'is-active' : ''} onClick={() => setUnits('metric')}>Metric</button><button type="button" className={units === 'imperial' ? 'is-active' : ''} onClick={() => setUnits('imperial')}>Imperial</button></div></div>
        <Field label="Birthday" hint="Used to calculate age on each recommendation date." required><Input type="date" max={eighteenYearsAgo()} value={dateOfBirth} onChange={(event) => setDateOfBirth(event.target.value)} /></Field>
        <Field label="Energy equation" hint="Used only by the calorie estimate." required><Select value={sex} onChange={(event) => setSex(event.target.value as SexForEnergy)}><option value="female">Female equation</option><option value="male">Male equation</option></Select></Field>
        <Field label={units === 'metric' ? 'Height (cm)' : 'Height (inches)'} required><div className="input-with-suffix"><Ruler /><Input type="number" inputMode="decimal" value={height} onChange={(event) => setHeight(event.target.value)} placeholder={units === 'metric' ? '165' : '65'} /><span>{units === 'metric' ? 'cm' : 'in'}</span></div></Field>
        <Field label={units === 'metric' ? 'Weight (kg)' : 'Weight (lb)'} required><div className="input-with-suffix"><Scale /><Input type="number" inputMode="decimal" value={weight} onChange={(event) => setWeight(event.target.value)} placeholder={units === 'metric' ? '62' : '137'} /><span>{units === 'metric' ? 'kg' : 'lb'}</span></div></Field>
        <div className="form-grid__full"><span className="field__label">Usual activity level</span><div className="choice-cards choice-cards--three">{(['low', 'moderate', 'high'] as ActivityLevel[]).map((level) => <button type="button" key={level} className={activity === level ? 'is-active' : ''} onClick={() => setActivity(level)}><strong>{level[0]?.toUpperCase()}{level.slice(1)}</strong><span>{level === 'low' ? 'Mostly seated day' : level === 'moderate' ? 'Regular movement' : 'Very active routine'}</span>{activity === level ? <Check /> : null}</button>)}</div></div>
        <div className="form-actions form-grid__full"><span /><Button size="lg" type="submit" loading={busy} disabled={busy}>Continue <ArrowRight /></Button></div>
      </form></Card>
      <p className="privacy-note">We only use these details for your nutrition estimate. They are not sent to general analytics.</p>
    </OnboardingFrame>
  )
}

export function OnboardingGoals() {
  const navigate = useNavigate()
  const profile = useMarlovaStore((state) => state.profile)
  const currentGoals = useMarlovaStore((state) => state.goals)
  const saveGoals = useMarlovaStore((state) => state.saveGoals)
  const recommendation = useMemo(() => profile ? recommendGoals(profile) : null, [profile])
  const [calories, setCalories] = useState(String(currentGoals?.baseCalories ?? recommendation?.baseCalories ?? ''))
  const [protein, setProtein] = useState(String(currentGoals?.proteinG ?? recommendation?.proteinG ?? ''))
  const [carbs, setCarbs] = useState(String(currentGoals?.carbohydratesG ?? recommendation?.carbohydratesG ?? ''))
  const [fat, setFat] = useState(String(currentGoals?.fatG ?? recommendation?.fatG ?? ''))
  const [macrosEnabled, setMacrosEnabled] = useState(currentGoals ? currentGoals.proteinG !== null : true)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  if (!profile || !recommendation) return <Navigate to="/onboarding/profile" replace />

  const submit = async (event: FormEvent) => {
    event.preventDefault()
    const next: Goals = {
      ...recommendation,
      baseCalories: Math.max(1, Number(calories)),
      proteinG: macrosEnabled ? Math.max(0, Number(protein)) : null,
      carbohydratesG: macrosEnabled ? Math.max(0, Number(carbs)) : null,
      fatG: macrosEnabled ? Math.max(0, Number(fat)) : null,
      source: Number(calories) === recommendation.baseCalories ? 'recommended' : 'manual',
    }
    setBusy(true); setError('')
    try { await saveGoals(next); navigate('/onboarding/hand') } catch (reason) { setError(reason instanceof ApiError ? reason.message : 'Your goals could not be saved.') } finally { setBusy(false) }
  }

  return (
    <OnboardingFrame step={2}>
      <div className="onboarding-heading"><span className="onboarding-heading__icon"><Utensils /></span><p className="eyebrow">Your starting point</p><h1>Set your daily goals</h1><p>Use our non-clinical estimate as-is, or make it fit your preferences.</p></div>
      <Card className="onboarding-card goals-card">
        <div className="recommendation-banner"><span><Sparkles /></span><div><strong>Your suggested starting point</strong><p>Calculated with Mifflin–St Jeor v1 and your usual activity level.</p></div><b>{recommendation.baseCalories.toLocaleString()} <small>kcal/day</small></b></div>
        <form onSubmit={submit}>
          {error ? <Notice tone="danger">{error}</Notice> : null}
          <Field label="Daily calorie target" hint="Editable now and anytime in Settings." required><div className="goal-input goal-input--calories"><Input type="number" value={calories} onChange={(event) => setCalories(event.target.value)} /><span>kcal</span></div></Field>
          <div className="macro-toggle"><div><strong>Track macronutrients</strong><p>Optional — you can use Marlova for calories only.</p></div><label className="switch"><input type="checkbox" checked={macrosEnabled} onChange={(event) => setMacrosEnabled(event.target.checked)} /><span /></label></div>
          {macrosEnabled ? <div className="goal-macros"><Field label="Protein"><div className="goal-input"><Input type="number" value={protein} onChange={(event) => setProtein(event.target.value)} /><span>g</span></div></Field><Field label="Carbohydrates"><div className="goal-input"><Input type="number" value={carbs} onChange={(event) => setCarbs(event.target.value)} /><span>g</span></div></Field><Field label="Fat"><div className="goal-input"><Input type="number" value={fat} onChange={(event) => setFat(event.target.value)} /><span>g</span></div></Field></div> : <Notice>Macro targets are off. Calories and meal estimates will still work normally.</Notice>}
          <div className="form-actions"><Button variant="ghost" type="button" onClick={() => navigate('/onboarding/profile')}><ArrowLeft /> Back</Button><Button size="lg" type="submit" loading={busy} disabled={busy}>Use these goals <ArrowRight /></Button></div>
        </form>
      </Card>
      <p className="privacy-note">This is an editable estimate, not medical or dietary advice.</p>
    </OnboardingFrame>
  )
}

export function OnboardingHand() {
  const navigate = useNavigate()
  const profile = useMarlovaStore((state) => state.profile)
  const saveHand = useMarlovaStore((state) => state.saveHand)
  const units = profile?.preferredUnits ?? 'metric'
  const [length, setLength] = useState(profile?.handLengthMm ? String(units === 'metric' ? profile.handLengthMm / 10 : profile.handLengthMm / 25.4) : '')
  const [width, setWidth] = useState(profile?.palmWidthMm ? String(units === 'metric' ? profile.palmWidthMm / 10 : profile.palmWidthMm / 25.4) : '')
  const [busy, setBusy] = useState(false)

  const finish = async (skip: boolean) => {
    setBusy(true)
    await saveHand({
      handLengthMm: skip || !length ? null : Math.round(Number(length) * (units === 'metric' ? 10 : 25.4)),
      palmWidthMm: skip || !width ? null : Math.round(Number(width) * (units === 'metric' ? 10 : 25.4)),
      handSetupSkipped: skip,
    })
    navigate('/onboarding/tutorial')
    setBusy(false)
  }

  return (
    <OnboardingFrame step={3}>
      <div className="onboarding-heading"><span className="onboarding-heading__icon"><Hand /></span><p className="eyebrow">Optional portion reference</p><h1>Teach Marlova your hand size</h1><p>A familiar reference can make portion estimates more useful.</p></div>
      <Card className="onboarding-card hand-card">
        <div className="hand-illustration" role="img" aria-label="Illustration showing hand length from wrist crease to middle fingertip and palm width excluding thumb"><div className="hand-shape"><span className="finger finger--1"/><span className="finger finger--2"/><span className="finger finger--3"/><span className="finger finger--4"/><span className="palm"/><span className="thumb"/></div><i className="measure measure--length"><b>↕</b><span>Hand length</span></i><i className="measure measure--width"><b>↔</b><span>Palm width</span></i></div>
        <div className="hand-form"><h2>Your measurements</h2><p>Measure straight across, without following the curve of your hand.</p><Field label="Hand length" hint="Wrist crease to middle fingertip"><div className="input-with-suffix"><Input type="number" step="0.1" value={length} onChange={(event) => setLength(event.target.value)} /><span>{units === 'metric' ? 'cm' : 'in'}</span></div></Field><Field label="Palm width" hint="Widest point, excluding the thumb"><div className="input-with-suffix"><Input type="number" step="0.1" value={width} onChange={(event) => setWidth(event.target.value)} /><span>{units === 'metric' ? 'cm' : 'in'}</span></div></Field><Notice><strong>Privacy note.</strong> Only the measurements are used. A hand photo is not required.</Notice></div>
        <div className="form-actions hand-card__actions"><Button variant="ghost" onClick={() => navigate('/onboarding/goals')}><ArrowLeft /> Back</Button><Button variant="secondary" onClick={() => void finish(true)} disabled={busy}>Skip for now</Button><Button size="lg" onClick={() => void finish(false)} loading={busy} disabled={busy || !length || !width}>Save & continue <ArrowRight /></Button></div>
      </Card>
    </OnboardingFrame>
  )
}

const tutorialSlides = [
  { icon: Camera, title: 'Capture the full meal', body: 'Use clear, even lighting and keep the entire plate or container in frame.', tip: 'Avoid heavy shadows and strong filters.' },
  { icon: ScanLine, title: 'Give portions a reference', body: 'Visible plate edges, packaging, or your hand can make serving size easier to estimate.', tip: 'A familiar plate or bowl also helps.' },
  { icon: PackageSearch, title: 'Show packaged products clearly', body: 'Include the front of the package and add any known brand, flavor, or package size.', tip: 'Marlova keeps variants separate.' },
  { icon: ChefHat, title: 'Review what the photo can’t see', body: 'Add hidden ingredients such as oil, butter, dressing, sauces, sugar, or cream.', tip: 'Your corrections always override the estimate.' },
]

export function OnboardingTutorial() {
  const navigate = useNavigate()
  const setOnboardingStep = useMarlovaStore((state) => state.setOnboardingStep)
  const [slide, setSlide] = useState(0)
  const [busy, setBusy] = useState(false)
  const current = tutorialSlides[slide] ?? tutorialSlides[0]!
  const Icon = current.icon
  const finish = async () => { setBusy(true); await setOnboardingStep('completed'); navigate('/today'); setBusy(false) }

  return (
    <OnboardingFrame step={4}>
      <Card className="tutorial-card">
        <div className={`tutorial-art tutorial-art--${slide + 1}`}><span><Icon /></span><div className="tutorial-plate"><i/><i/><i/></div></div>
        <div className="tutorial-content"><p className="eyebrow">Quick tip {slide + 1} of {tutorialSlides.length}</p><h1>{current.title}</h1><p>{current.body}</p><div className="tutorial-tip"><Lightbulb /><span>{current.tip}</span></div><div className="tutorial-dots">{tutorialSlides.map((item, index) => <button key={item.title} className={index === slide ? 'is-active' : ''} onClick={() => setSlide(index)} aria-label={`Show tip ${index + 1}`} />)}</div><div className="form-actions"><Button variant="ghost" onClick={() => slide === 0 ? navigate('/onboarding/hand') : setSlide((value) => value - 1)}><ArrowLeft /> Back</Button><Button size="lg" loading={busy} disabled={busy} onClick={() => slide === tutorialSlides.length - 1 ? void finish() : setSlide((value) => value + 1)}>{slide === tutorialSlides.length - 1 ? 'Start logging' : 'Next'} <ArrowRight /></Button></div></div>
      </Card>
    </OnboardingFrame>
  )
}
