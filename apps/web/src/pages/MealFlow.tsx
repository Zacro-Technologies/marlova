import { AlertTriangle, ArrowLeft, ArrowRight, Beef, Camera, Check, CheckCircle2, ChefHat, ChevronRight, CircleHelp, Cookie, FileImage, Info, Leaf, LoaderCircle, Moon, Package, PackageCheck, Pencil, RotateCcw, ScanLine, Sparkles, SunMedium, Upload, Utensils, WandSparkles, X } from 'lucide-react'
import { useEffect, useRef, useState, type ChangeEvent, type FormEvent } from 'react'
import { Navigate, useNavigate, useParams } from 'react-router-dom'
import clsx from 'clsx'
import { Button, Card, Field, formatKcal, formatMacro, Notice, PageHeader, Textarea, Input, WizardProgress } from '../components/UI'
import { useImageUrl } from '../hooks/useImageUrl'
import { apiAnalysisProvider, demoAnalysisProvider } from '../lib/analysis'
import { deleteImage, preprocessImage, storeImage } from '../lib/db'
import { categoryLabels } from '../lib/nutrition'
import { useMarlovaStore } from '../store'
import type { Meal, MealCategory, SourceType } from '../types'

const wizardLabels = ['Meal', 'Photo', 'Source', 'Details']
const categoryOptions: Array<{ value: MealCategory; icon: typeof SunMedium; description: string; tint: string }> = [
  { value: 'breakfast', icon: SunMedium, description: 'Your first meal or morning bite', tint: 'amber' },
  { value: 'lunch', icon: Utensils, description: 'Midday meals and light lunches', tint: 'teal' },
  { value: 'dinner', icon: Moon, description: 'Evening meals and main plates', tint: 'purple' },
  { value: 'snack', icon: Cookie, description: 'Snacks, drinks, and smaller bites', tint: 'pink' },
]

function FlowFrame({ step, children }: { step: number; children: React.ReactNode }) {
  const navigate = useNavigate()
  return <div className="page flow-page"><div className="flow-top"><button className="icon-button" onClick={() => navigate(step === 1 ? '/today' : step === 2 ? '/log/category' : step === 3 ? '/log/photo' : '/log/source')} aria-label="Go back"><ArrowLeft /></button><WizardProgress current={step} labels={wizardLabels} /><button className="icon-button" onClick={() => navigate('/today')} aria-label="Cancel meal logging"><X /></button></div>{children}</div>
}

export function MealCategoryPage() {
  const navigate = useNavigate()
  const draft = useMarlovaStore((state) => state.draft)
  const updateDraft = useMarlovaStore((state) => state.updateDraft)
  return <FlowFrame step={1}><div className="flow-heading"><p className="eyebrow">Log a meal</p><h1>When did you have it?</h1><p>Choose the closest match. You can change this before saving.</p></div><div className="category-picker">{categoryOptions.map(({ value, icon: Icon, description, tint }) => <button key={value} className={clsx('category-option', `category-option--${tint}`, draft.category === value && 'is-active')} onClick={() => updateDraft({ category: value })}><span><Icon /></span><div><strong>{categoryLabels[value]}</strong><small>{description}</small></div>{draft.category === value ? <CheckCircle2 /> : <ChevronRight />}</button>)}</div><div className="flow-actions"><span/><Button size="lg" disabled={!draft.category} onClick={() => navigate('/log/photo')}>Continue <ArrowRight /></Button></div></FlowFrame>
}

export function MealPhotoPage() {
  const navigate = useNavigate()
  const draft = useMarlovaStore((state) => state.draft)
  const updateDraft = useMarlovaStore((state) => state.updateDraft)
  const previewUrl = useImageUrl(draft.imageKey)
  const [processing, setProcessing] = useState(false)
  const [error, setError] = useState('')
  const inputRef = useRef<HTMLInputElement>(null)

  const selectImage = async (event: ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0]
    if (!file) return
    setProcessing(true); setError('')
    try {
      const image = await preprocessImage(file)
      await storeImage(image)
      if (draft.imageKey) await deleteImage(draft.imageKey)
      updateDraft({ imageKey: image.id, imageHash: image.hash, imageWidth: image.width, imageHeight: image.height, imageBytes: image.blob.size })
    } catch (reason) {
      setError(reason instanceof Error ? reason.message : 'This file could not be used as a food image.')
    } finally { setProcessing(false); event.target.value = '' }
  }

  if (!draft.category) return <Navigate to="/log/category" replace />
  return <FlowFrame step={2}><div className="flow-heading"><p className="eyebrow">Add a photo</p><h1>Let’s see your {categoryLabels[draft.category].toLowerCase()}</h1><p>A clear photo gives you a better starting estimate.</p></div>{error ? <Notice tone="danger">{error}</Notice> : null}<Card className="photo-card">
    {previewUrl ? <div className="photo-preview"><img src={previewUrl} alt="Processed meal preview" /><div className="photo-preview__overlay"><span><Check /> Ready to analyze</span><button onClick={() => inputRef.current?.click()}><RotateCcw /> Replace photo</button></div><div className="scan-corners"><i/><i/><i/><i/></div></div> : <button className="photo-dropzone" onClick={() => inputRef.current?.click()} disabled={processing}><span className="photo-dropzone__icon">{processing ? <LoaderCircle className="spin" /> : <Camera />}</span><strong>{processing ? 'Preparing your photo…' : 'Take or choose a photo'}</strong><p>JPEG, PNG, or WebP. We resize it and remove metadata before upload.</p><b><Upload /> Choose from library</b></button>}
    <input ref={inputRef} className="sr-only" type="file" accept="image/jpeg,image/png,image/webp" onChange={selectImage} />
    {draft.imageKey ? <div className="photo-metadata"><span><FileImage /> Processed image</span><span>{draft.imageWidth} × {draft.imageHeight}</span><span>{Math.max(1, Math.round((draft.imageBytes ?? 0) / 1024))} KB</span></div> : null}
  </Card><div className="photo-tips"><strong><Sparkles /> For a better estimate</strong><div><span><ScanLine />Fit the full meal and plate edges in frame</span><span><Leaf />Use clear, even lighting</span><span><Package />Make packaging readable when relevant</span></div></div><div className="flow-actions"><Button variant="ghost" onClick={() => navigate('/log/category')}><ArrowLeft /> Back</Button><Button size="lg" disabled={!draft.imageKey || processing} onClick={() => navigate('/log/source')}>Continue <ArrowRight /></Button></div></FlowFrame>
}

export function MealSourcePage() {
  const navigate = useNavigate()
  const draft = useMarlovaStore((state) => state.draft)
  const updateDraft = useMarlovaStore((state) => state.updateDraft)
  if (!draft.imageKey) return <Navigate to="/log/photo" replace />
  const options: Array<{ value: SourceType; icon: typeof ChefHat; title: string; description: string; examples: string; color: string }> = [
    { value: 'prepared', icon: ChefHat, title: 'Homemade or prepared', description: 'A meal without confirmed packaged-product nutrition.', examples: 'Home cooking, restaurant, café, bakery, takeaway', color: 'purple' },
    { value: 'commercial', icon: PackageCheck, title: 'Commercial product', description: 'A packaged or branded item with manufacturer information.', examples: 'Snack bar, bottled drink, ready meal, packaged food', color: 'green' },
  ]
  return <FlowFrame step={3}><div className="flow-heading"><p className="eyebrow">Food source</p><h1>What kind of meal is this?</h1><p>This helps Marlova choose the most reliable evidence.</p></div><div className="source-options">{options.map(({ value, icon: Icon, title, description, examples, color }) => <button key={value} className={clsx('source-option', `source-option--${color}`, draft.sourceType === value && 'is-active')} onClick={() => updateDraft({ sourceType: value })}><span className="source-option__icon"><Icon /></span><span className="source-option__check">{draft.sourceType === value ? <Check /> : null}</span><strong>{title}</strong><p>{description}</p><small>{examples}</small></button>)}</div><Notice><strong>Not sure?</strong> Choose homemade or prepared. You can still mention a brand in the next step.</Notice><div className="flow-actions"><Button variant="ghost" onClick={() => navigate('/log/photo')}><ArrowLeft /> Back</Button><Button size="lg" disabled={!draft.sourceType} onClick={() => navigate('/log/context')}>Continue <ArrowRight /></Button></div></FlowFrame>
}

export function MealContextPage() {
  const navigate = useNavigate()
  const draft = useMarlovaStore((state) => state.draft)
  const updateDraft = useMarlovaStore((state) => state.updateDraft)
  const createMeal = useMarlovaStore((state) => state.createMealFromDraft)
  const profile = useMarlovaStore((state) => state.profile)
  const [offline, setOffline] = useState(!navigator.onLine)
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState('')
  useEffect(() => { const online = () => setOffline(false); const gone = () => setOffline(true); window.addEventListener('online', online); window.addEventListener('offline', gone); return () => { window.removeEventListener('online', online); window.removeEventListener('offline', gone) } }, [])
  if (!draft.sourceType) return <Navigate to="/log/source" replace />
  const submit = async (event: FormEvent) => {
    event.preventDefault()
    if (offline) return
    setSubmitting(true); setError('')
    try { const id = await createMeal(); navigate(`/log/analyzing/${id}`) } catch (reason) { setError(reason instanceof Error ? reason.message : 'The meal could not be uploaded. Your draft is still safe.') } finally { setSubmitting(false) }
  }
  return <FlowFrame step={4}><div className="flow-heading"><p className="eyebrow">Helpful details</p><h1>{draft.sourceType === 'commercial' ? 'Tell us what you know' : 'Add anything the photo can’t show'}</h1><p>Optional context often makes the first estimate more useful.</p></div><Card className="context-card"><form onSubmit={submit}>
    <Field label={draft.sourceType === 'commercial' ? 'Description or visible details' : 'Meal description'} hint={draft.sourceType === 'prepared' ? 'Dish name, ingredients, hidden oils or sauces, and amount eaten.' : 'What can you read or recognize on the package?'}><Textarea rows={5} value={draft.userDescription} onChange={(event) => updateDraft({ userDescription: event.target.value })} placeholder={draft.sourceType === 'prepared' ? 'e.g. Chicken curry with coconut milk, about 1½ cups rice, cooked with a little oil' : 'e.g. Chocolate protein bar, one full bar'} /></Field>
    {draft.sourceType === 'commercial' ? <div className="product-fields"><Field label="Product name"><Input value={draft.productName} onChange={(event) => updateDraft({ productName: event.target.value })} placeholder="Product name" /></Field><Field label="Brand"><Input value={draft.productBrand} onChange={(event) => updateDraft({ productBrand: event.target.value })} placeholder="Brand" /></Field><Field label="Variant or flavor"><Input value={draft.productVariant} onChange={(event) => updateDraft({ productVariant: event.target.value })} placeholder="e.g. Chocolate sea salt" /></Field><Field label="Package size"><Input value={draft.packageSize} onChange={(event) => updateDraft({ packageSize: event.target.value })} placeholder="e.g. 55 g" /></Field></div> : null}
    <div className="context-summary"><div><span><Camera /></span><p><strong>Photo ready</strong><small>{draft.imageWidth} × {draft.imageHeight} processed image</small></p><Check /></div><div><span><Utensils /></span><p><strong>{draft.category ? categoryLabels[draft.category] : 'Meal'}</strong><small>{draft.sourceType === 'prepared' ? 'Homemade or prepared' : 'Commercial product'}</small></p><Check /></div><div><span><CircleHelp /></span><p><strong>Hand reference</strong><small>{profile?.handLengthMm ? `${profile.handLengthMm / 10} cm length · ${profile.palmWidthMm ? profile.palmWidthMm / 10 : '—'} cm width` : 'Not provided — that’s okay'}</small></p>{profile?.handLengthMm ? <Check /> : <span>Optional</span>}</div></div>
    {error ? <Notice tone="danger">{error}</Notice> : null}
    {offline ? <Notice tone="warning" title="You’re offline"><span>Your draft and processed photo are safe on this device. Reconnect to analyze it.</span></Notice> : <Notice tone="info"><strong>Before analysis:</strong> In normal account mode, your processed image and relevant context are sent to Marlova’s configured server-side AI provider. Production is restricted to the approved paid Gemini project; demo mode stays on this device.</Notice>}
    <div className="flow-actions"><Button variant="ghost" type="button" onClick={() => navigate('/log/source')}><ArrowLeft /> Back</Button><Button size="lg" type="submit" loading={submitting} disabled={offline || submitting}>Analyze meal <WandSparkles /></Button></div>
  </form></Card></FlowFrame>
}

const runningAnalysis = new Map<string, Promise<void>>()

function analyzeOnce(meal: Meal): Promise<void> {
  const existing = runningAnalysis.get(meal.id)
  if (existing) return existing
  const provider = useMarlovaStore.getState().runtimeMode === 'api' ? apiAnalysisProvider : demoAnalysisProvider
  const job = provider.analyze({ meal }).then((analysis) => {
    const current = useMarlovaStore.getState().meals.find((candidate) => candidate.id === meal.id)
    if (current?.status === 'analyzing') useMarlovaStore.getState().setMealAnalysis(meal.id, analysis)
  }).catch(() => useMarlovaStore.getState().setMealStatus(meal.id, 'failed')).finally(() => runningAnalysis.delete(meal.id))
  runningAnalysis.set(meal.id, job)
  return job
}

const analysisStages = [
  { icon: Upload, label: 'Uploading photo' },
  { icon: ScanLine, label: 'Identifying foods' },
  { icon: Beef, label: 'Estimating portions' },
  { icon: Leaf, label: 'Checking nutrition' },
  { icon: Sparkles, label: 'Preparing result' },
]

export function AnalyzePage() {
  const { mealId = '' } = useParams()
  const navigate = useNavigate()
  const meal = useMarlovaStore((state) => state.meals.find((candidate) => candidate.id === mealId))
  const runtimeMode = useMarlovaStore((state) => state.runtimeMode)
  const refreshMeal = useMarlovaStore((state) => state.refreshMeal)
  const imageUrl = useImageUrl(meal?.imageKey ?? null)
  const [stage, setStage] = useState(0)
  const [recovering, setRecovering] = useState(runtimeMode === 'api' && !meal)
  useEffect(() => { const timer = window.setInterval(() => setStage((value) => Math.min(value + 1, analysisStages.length - 1)), 430); return () => window.clearInterval(timer) }, [])
  useEffect(() => {
    if (meal || runtimeMode !== 'api' || !mealId) return
    let active = true
    setRecovering(true)
    void refreshMeal(mealId).catch(() => undefined).finally(() => { if (active) setRecovering(false) })
    return () => { active = false }
  }, [meal, mealId, refreshMeal, runtimeMode])
  useEffect(() => {
    if (!meal) return
    if (meal.status === 'needs_review') {
      navigate(`/log/review/${meal.id}`, { replace: true })
      return
    }
    if (meal.status === 'analyzing' || meal.status === 'uploaded') {
      if (meal.status === 'uploaded') useMarlovaStore.getState().setMealStatus(meal.id, 'analyzing')
      void analyzeOnce({ ...meal, status: 'analyzing' }).then(() => {
        const current = useMarlovaStore.getState().meals.find((candidate) => candidate.id === meal.id)
        if (current?.status === 'needs_review') navigate(`/log/review/${meal.id}`, { replace: true })
      })
    }
  }, [meal, navigate])
  if (!meal && recovering) return <div className="analysis-page"><div className="analysis-page__card"><div className="analysis-copy"><LoaderCircle className="spin" /><h1>Restoring your meal…</h1><p>Your uploaded meal is being reloaded securely.</p></div></div></div>
  if (!meal) return <Navigate to="/log/category" replace />
  if (meal.status === 'failed') return <div className="page narrow-page"><Card className="analysis-failed"><AlertTriangle /><h1>Analysis could not be completed</h1><p>Your draft is still available. Try again or use another photo with the full meal visible.</p><div><Button onClick={() => { useMarlovaStore.getState().setMealStatus(meal.id, 'analyzing'); void analyzeOnce(meal) }}><RotateCcw /> Try again</Button><Button variant="secondary" onClick={() => navigate('/log/photo')}>Replace image</Button></div></Card></div>
  return <div className="analysis-page"><div className="analysis-page__card"><div className="analysis-visual">{imageUrl ? <img src={imageUrl} alt="Meal being analyzed" /> : <div className="analysis-placeholder"><Utensils /></div>}<div className="analysis-scan"/><span><Sparkles /> Working on your estimate</span></div><div className="analysis-copy"><p className="eyebrow">Analyzing your meal</p><h1>Turning your photo into a useful starting point</h1><p>This usually takes less than a minute. These stages explain the process; the server response is authoritative.</p><div className="analysis-stages">{analysisStages.map(({ icon: Icon, label }, index) => <div key={label} className={clsx(index < stage && 'is-done', index === stage && 'is-active')}><span>{index < stage ? <Check /> : index === stage ? <LoaderCircle className="spin" /> : <Icon />}</span><strong>{label}</strong></div>)}</div><div className="analysis-safety"><Info /><span>You’ll review the estimate before anything is added to your day.</span></div></div></div></div>
}

export function MealReviewPage() {
  const { mealId = '' } = useParams()
  const navigate = useNavigate()
  const meal = useMarlovaStore((state) => state.meals.find((candidate) => candidate.id === mealId))
  const setMealAnalysis = useMarlovaStore((state) => state.setMealAnalysis)
  const confirmMeal = useMarlovaStore((state) => state.confirmMeal)
  const updateMeal = useMarlovaStore((state) => state.updateMeal)
  const resetDraft = useMarlovaStore((state) => state.resetDraft)
  const updateDraft = useMarlovaStore((state) => state.updateDraft)
  const deleteMeal = useMarlovaStore((state) => state.deleteMeal)
  const confirmProductMatch = useMarlovaStore((state) => state.confirmProductMatch)
  const refreshMeal = useMarlovaStore((state) => state.refreshMeal)
  const runtimeMode = useMarlovaStore((state) => state.runtimeMode)
  const imageUrl = useImageUrl(meal?.imageKey ?? null)
  const analysis = meal?.analyses.find((candidate) => candidate.id === meal.currentAnalysisId)
  const [description, setDescription] = useState(analysis?.description ?? '')
  const [refining, setRefining] = useState(false)
  const [saving, setSaving] = useState(false)
  const [actionError, setActionError] = useState('')
  const [showDetails, setShowDetails] = useState(true)
  const [recovering, setRecovering] = useState(runtimeMode === 'api' && (!meal || !analysis))
  useEffect(() => {
    if (runtimeMode !== 'api' || !mealId) return
    let active = true
    setRecovering(true)
    void refreshMeal(mealId)
      .catch((reason) => {
        if (active) setActionError(reason instanceof Error ? reason.message : 'The analyzed meal could not be reloaded.')
      })
      .finally(() => {
        if (active) setRecovering(false)
      })
    return () => { active = false }
  }, [mealId, refreshMeal, runtimeMode])
  useEffect(() => setDescription(analysis?.description ?? ''), [analysis?.description])
  if ((!meal || !analysis) && recovering) return <div className="analysis-page"><div className="analysis-page__card"><div className="analysis-copy"><LoaderCircle className="spin" /><h1>Loading your estimate…</h1><p>Your completed analysis is being restored securely.</p></div></div></div>
  if (!meal || !analysis) return <Navigate to={meal?.status === 'analyzing' ? `/log/analyzing/${mealId}` : '/today'} replace />

  const refine = async () => {
    setRefining(true); setActionError('')
    const provider = useMarlovaStore.getState().runtimeMode === 'api' ? apiAnalysisProvider : demoAnalysisProvider
    try { const result = await provider.refine({ meal, editedDescription: description }); setMealAnalysis(meal.id, result) } catch (reason) { setActionError(reason instanceof Error ? reason.message : 'The estimate could not be refined. Your current result is unchanged.') } finally { setRefining(false) }
  }
  const replaceImage = async () => {
    resetDraft(meal.category)
    updateDraft({ sourceType: meal.sourceType, userDescription: meal.userDescription, productName: meal.productName, productBrand: meal.productBrand, productVariant: meal.productVariant, packageSize: meal.packageSize })
    await deleteMeal(meal.id)
    navigate('/log/photo')
  }
  const save = async () => {
    setSaving(true); setActionError('')
    try { await updateMeal(meal.id, { currentDescription: analysis.description }); await confirmMeal(meal.id, analysis.id); resetDraft(); navigate('/today', { state: { saved: true } }) } catch (reason) { setActionError(reason instanceof Error ? reason.message : 'The meal could not be saved. Your review is still available.') } finally { setSaving(false) }
  }

  return <div className="page review-page"><PageHeader eyebrow={`Analysis version ${analysis.version}`} title="Review your estimate" description="You have the final say. Correct anything the photo couldn’t show." backTo="/today" />
    {actionError ? <Notice tone="danger">{actionError}</Notice> : null}
    <div className="review-grid"><aside className="review-image-card">{imageUrl ? <img src={imageUrl} alt="Meal under review" /> : <div><Utensils /></div>}<button onClick={() => void replaceImage()}><Camera /> Replace image</button><span>{categoryLabels[meal.category]} · {meal.sourceType === 'prepared' ? 'Prepared meal' : 'Commercial product'}</span></aside>
      <main className="review-content"><Card className="nutrition-hero"><div className="nutrition-hero__top"><div><p>Estimated energy</p><strong>{analysis.totals.calories.toLocaleString()} <small>kcal</small></strong><span>Likely range {analysis.range.caloriesMin}–{analysis.range.caloriesMax} kcal</span></div><span className={`confidence confidence--${analysis.confidence}`}><i />{analysis.confidence} confidence</span></div><div className="nutrition-macros"><span><b>{formatMacro(analysis.totals.proteinG)}</b>Protein</span><span><b>{formatMacro(analysis.totals.carbohydratesG)}</b>Carbohydrates</span><span><b>{formatMacro(analysis.totals.fatG)}</b>Fat</span></div></Card>
        <Card className="description-card"><div className="card-heading"><div><p className="eyebrow">Meal description</p><h2>What the estimate is based on</h2></div><Pencil /></div><Textarea rows={4} value={description} onChange={(event) => setDescription(event.target.value)} /><div className="description-actions"><span>{description.length} characters · your edits override visual guesses</span><Button variant="secondary" loading={refining} disabled={description.trim() === analysis.description.trim()} onClick={refine}><WandSparkles /> Refine estimate</Button></div></Card>
        {analysis.clarificationQuestion ? <Notice tone="warning" title="One detail could help">{analysis.clarificationQuestion}</Notice> : null}
        <Card className="components-card"><button className="components-card__toggle" onClick={() => setShowDetails((value) => !value)}><div><p className="eyebrow">Components</p><h2>Estimated meal breakdown</h2></div><span>{analysis.components.length} items <ChevronRight className={showDetails ? 'rotate' : ''} /></span></button>{showDetails ? <div className="components-list">{analysis.components.map((component) => <div key={component.id}><span className="component-icon"><Leaf /></span><div><strong>{component.name}</strong><small>{component.quantity} · about {component.estimatedGrams} g{component.preparation ? ` · ${component.preparation}` : ''}</small><i>{component.sourceType.replace('_', ' ')}</i></div><b>{component.nutrition.calories} <small>kcal</small></b></div>)}</div> : null}</Card>
        {analysis.productMatches.length ? <Card className="product-match-card"><div className="card-heading"><div><p className="eyebrow">Product match</p><h2>Candidate to confirm</h2></div><PackageCheck /></div>{analysis.productMatches.map((product) => <div className="product-candidate" key={product.id}><span><Package /></span><div><strong>{product.name}</strong><p>{product.serving} · {product.publisher}</p><small>{product.matchConfidence.replaceAll('_', ' ')}</small></div><Button variant="secondary" size="sm" disabled={product.confirmedByUser} onClick={() => void confirmProductMatch(meal.id, analysis.id, product.id)}><Check /> {product.confirmedByUser ? 'Confirmed' : 'Confirm'}</Button></div>)}<Notice>Source-backed per-serving values stay separate from Marlova’s estimated amount consumed.</Notice></Card> : null}
        <Card className="assumptions-card"><div><AlertTriangle /><span><strong>Material assumptions</strong><p>Review these before saving.</p></span></div><ul>{analysis.assumptions.map((assumption) => <li key={assumption}>{assumption}</li>)}</ul><div className="confidence-reasons">{analysis.confidenceReasons.map((reason) => <span key={reason}><Check />{reason}</span>)}</div></Card>
      </main></div>
    <div className="review-save-bar"><div><span><strong>{formatKcal(analysis.totals.calories)}</strong> will be added to {categoryLabels[meal.category].toLowerCase()}</span><small>Values remain editable after saving.</small></div><Button variant="ghost" onClick={() => navigate('/today')}>Save for later</Button><Button size="lg" loading={saving} disabled={saving} onClick={() => void save()}><Check /> Save meal</Button></div>
  </div>
}
