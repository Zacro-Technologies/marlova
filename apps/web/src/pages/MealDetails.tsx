import { AlertTriangle, CameraOff, Check, ChevronDown, Clock3, Edit3, Package, RotateCcw, Salad, Trash2, Utensils } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Navigate, useNavigate, useParams } from 'react-router-dom'
import { Button, Card, formatKcal, formatMacro, Notice, PageHeader, Select } from '../components/UI'
import { useImageUrl } from '../hooks/useImageUrl'
import { deleteImage } from '../lib/db'
import { categoryLabels } from '../lib/nutrition'
import { useMarlovaStore } from '../store'
import type { MealCategory } from '../types'

export function MealDetailsPage() {
  const { mealId = '' } = useParams()
  const navigate = useNavigate()
  const meal = useMarlovaStore((state) => state.meals.find((candidate) => candidate.id === mealId))
  const updateMeal = useMarlovaStore((state) => state.updateMeal)
  const deleteMeal = useMarlovaStore((state) => state.deleteMeal)
  const deleteMealImage = useMarlovaStore((state) => state.deleteMealImage)
  const refreshMeal = useMarlovaStore((state) => state.refreshMeal)
  const runtimeMode = useMarlovaStore((state) => state.runtimeMode)
  const imageUrl = useImageUrl(meal?.imageKey ?? null)
  const [showVersions, setShowVersions] = useState(false)
  useEffect(() => { if (runtimeMode === 'api' && mealId) void refreshMeal(mealId) }, [mealId, refreshMeal, runtimeMode])
  if (!meal || meal.status !== 'confirmed') return <Navigate to="/history" replace />
  const analysis = meal.analyses.find((candidate) => candidate.id === meal.confirmedAnalysisId)
  if (!analysis) return <Navigate to="/history" replace />

  const removeMeal = async () => {
    if (!window.confirm('Delete this meal? It will be removed from daily totals, and its stored image will be deleted.')) return
    if (meal.imageKey) await deleteImage(meal.imageKey)
    await deleteMeal(meal.id)
    navigate('/today')
  }
  const removeImage = async () => {
    if (!meal.imageKey || !window.confirm('Delete only this image? The nutrition record and daily totals will remain.')) return
    await deleteImage(meal.imageKey)
    await deleteMealImage(meal.id)
  }

  return <div className="page meal-details"><PageHeader eyebrow={categoryLabels[meal.category]} title={analysis.description} description={`${new Intl.DateTimeFormat(undefined, { dateStyle: 'long', timeStyle: 'short' }).format(new Date(meal.loggedAt))} · ${meal.timezone}`} backTo="/history" action={<Button variant="secondary" onClick={() => navigate(`/log/review/${meal.id}`)}><Edit3 /> Edit & refine</Button>} />
    <div className="meal-details-grid"><aside><Card className="details-image">{imageUrl ? <img src={imageUrl} alt={analysis.description} /> : <div><CameraOff /><span>Image removed</span></div>}{meal.imageKey ? <Button variant="ghost" size="sm" onClick={removeImage}><Trash2 /> Delete image only</Button> : null}</Card><Card className="details-meta"><div><Clock3 /><span><small>Logged</small><strong>{new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' }).format(new Date(meal.loggedAt))}</strong></span></div><div>{meal.sourceType === 'commercial' ? <Package /> : <Salad />}<span><small>Source</small><strong>{meal.sourceType === 'commercial' ? 'Commercial product' : 'Prepared meal'}</strong></span></div><label><Utensils /><span><small>Meal category</small><Select value={meal.category} onChange={(event) => updateMeal(meal.id, { category: event.target.value as MealCategory })}><option value="breakfast">Breakfast</option><option value="lunch">Lunch</option><option value="dinner">Dinner</option><option value="snack">Snacks</option></Select></span></label></Card></aside>
      <main><Card className="details-nutrition"><div><p className="eyebrow">Final estimate</p><strong>{formatKcal(analysis.totals.calories)}</strong><span className={`confidence confidence--${analysis.confidence}`}><i />{analysis.confidence} confidence</span></div><div className="nutrition-macros"><span><b>{formatMacro(analysis.totals.proteinG)}</b>Protein</span><span><b>{formatMacro(analysis.totals.carbohydratesG)}</b>Carbohydrates</span><span><b>{formatMacro(analysis.totals.fatG)}</b>Fat</span></div><small>Likely range: {analysis.range.caloriesMin}–{analysis.range.caloriesMax} kcal</small></Card>
      <Card className="details-components"><div className="card-heading"><div><p className="eyebrow">Breakdown</p><h2>Meal components</h2></div><span>{analysis.components.length} items</span></div>{analysis.components.map((component) => <div key={component.id}><span><Salad /></span><div><strong>{component.name}</strong><small>{component.quantity} · about {component.estimatedGrams} g</small></div><b>{component.nutrition.calories} kcal</b></div>)}</Card>
      <Card className="details-assumptions"><div className="card-heading"><div><p className="eyebrow">Review notes</p><h2>Assumptions & confidence</h2></div><AlertTriangle /></div><ul>{analysis.assumptions.map((item) => <li key={item}>{item}</li>)}</ul><div>{analysis.confidenceReasons.map((item) => <span key={item}><Check />{item}</span>)}</div></Card>
      <Card className="version-history"><button onClick={() => setShowVersions((value) => !value)}><span><RotateCcw /><span><strong>Analysis history</strong><small>{meal.analyses.length} immutable {meal.analyses.length === 1 ? 'version' : 'versions'} retained</small></span></span><ChevronDown className={showVersions ? 'rotate' : ''} /></button>{showVersions ? <div>{[...meal.analyses].reverse().map((version) => <div key={version.id}><span>v{version.version}</span><div><strong>{version.type === 'refinement' ? 'Refined estimate' : 'Initial estimate'}</strong><small>{new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(version.createdAt))} · {version.model}</small></div><b>{version.totals.calories} kcal</b>{version.id === meal.confirmedAnalysisId ? <em>Current</em> : null}</div>)}</div> : null}</Card>
      <Notice>Nutrition values are estimates. They are for personal tracking and are not medical advice.</Notice>
      <div className="danger-inline"><div><strong>Delete meal</strong><span>Removes this meal from totals and deletes its saved image.</span></div><Button variant="danger" onClick={removeMeal}><Trash2 /> Delete meal</Button></div></main></div>
  </div>
}
