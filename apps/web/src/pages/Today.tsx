import { Activity, Apple, ArrowRight, Calendar, ChevronLeft, ChevronRight, Coffee, Cookie, Flame, Moon, Pencil, Plus, Salad, Sparkles, SunMedium, Trash2, Utensils } from 'lucide-react'
import { useMemo, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { Button, Card, EmptyState, formatKcal, Notice } from '../components/UI'
import { buildDailySummary, categoryLabels, getLocalDate } from '../lib/nutrition'
import { useMarlovaStore } from '../store'
import type { MealCategory } from '../types'

const categoryMeta: Record<MealCategory, { icon: typeof Coffee; color: string; tint: string }> = {
  breakfast: { icon: Coffee, color: '#D97706', tint: '#FFF7E6' },
  lunch: { icon: SunMedium, color: '#16877E', tint: '#E9F8F5' },
  dinner: { icon: Moon, color: '#6D28D9', tint: '#F2EBFF' },
  snack: { icon: Cookie, color: '#DB2777', tint: '#FFF0F6' },
}

function dateLabel(date: string) {
  const current = getLocalDate()
  if (date === current) return 'Today'
  const yesterday = new Date()
  yesterday.setDate(yesterday.getDate() - 1)
  if (date === getLocalDate(yesterday)) return 'Yesterday'
  return new Intl.DateTimeFormat(undefined, { weekday: 'short', month: 'short', day: 'numeric' }).format(new Date(`${date}T12:00:00`))
}

export function TodayPage() {
  const navigate = useNavigate()
  const profile = useMarlovaStore((state) => state.profile)
  const goals = useMarlovaStore((state) => state.goals)
  const meals = useMarlovaStore((state) => state.meals)
  const activities = useMarlovaStore((state) => state.activities)
  const deleteActivity = useMarlovaStore((state) => state.deleteActivity)
  const [selectedDate, setSelectedDate] = useState(getLocalDate())
  const [confirmDeleteId, setConfirmDeleteId] = useState<string | null>(null)
  const [removingId, setRemovingId] = useState<string | null>(null)
  const [activityError, setActivityError] = useState('')
  const summary = useMemo(() => buildDailySummary(selectedDate, profile?.timezone ?? 'UTC', goals, meals, activities), [selectedDate, profile?.timezone, goals, meals, activities])
  const percent = summary.adjustedTarget ? Math.min(100, Math.round((summary.consumed / summary.adjustedTarget) * 100)) : 0
  const shiftDate = (days: number) => {
    const date = new Date(`${selectedDate}T12:00:00`)
    date.setDate(date.getDate() + days)
    const result = getLocalDate(date)
    if (result <= getLocalDate()) setSelectedDate(result)
  }
  const removeActivity = async (activityId: string) => {
    setRemovingId(activityId); setActivityError('')
    try {
      await deleteActivity(activityId)
      setConfirmDeleteId(null)
    } catch (reason) {
      setActivityError(reason instanceof Error ? reason.message : 'The activity could not be deleted.')
    } finally {
      setRemovingId(null)
    }
  }

  return (
    <div className="page today-page">
      <header className="today-greeting"><div><p className="eyebrow">Your daily overview</p><h1>Good {new Date().getHours() < 12 ? 'morning' : new Date().getHours() < 18 ? 'afternoon' : 'evening'} <span>👋</span></h1><p>Here’s how your day is shaping up.</p></div><div className="date-switcher"><button onClick={() => shiftDate(-1)} aria-label="Previous day"><ChevronLeft /></button><span><Calendar /> <b>{dateLabel(selectedDate)}</b><small>{new Intl.DateTimeFormat(undefined, { month: 'long', day: 'numeric' }).format(new Date(`${selectedDate}T12:00:00`))}</small></span><button onClick={() => shiftDate(1)} disabled={selectedDate >= getLocalDate()} aria-label="Next day"><ChevronRight /></button></div></header>

      <section className="dashboard-grid">
        <Card className="energy-card">
          <div className="card-heading"><div><p className="eyebrow">Daily energy</p><h2>Calorie overview</h2></div><span className="status-chip"><Sparkles /> Updated now</span></div>
          <div className="energy-card__content">
            <div className="energy-ring" style={{ '--progress': `${percent * 3.6}deg` } as React.CSSProperties}><div><strong>{summary.remaining.toLocaleString()}</strong><span>kcal remaining</span><small>{percent}% consumed</small></div></div>
            <div className="energy-stats"><div><span className="stat-icon stat-icon--purple"><Utensils /></span><span><small>Consumed</small><strong>{summary.consumed.toLocaleString()} <i>kcal</i></strong></span></div><div><span className="stat-icon stat-icon--neutral"><Flame /></span><span><small>Base target</small><strong>{summary.baseTarget.toLocaleString()} <i>kcal</i></strong></span></div><div><span className="stat-icon stat-icon--green"><Activity /></span><span><small>Activity added</small><strong>+{summary.activityCalories.toLocaleString()} <i>kcal</i></strong></span></div><div className="energy-stats__total"><small>Adjusted target</small><strong>{summary.adjustedTarget.toLocaleString()} kcal</strong></div></div>
          </div>
          {summary.overTarget > 0 ? <div className="neutral-overage">Today is {formatKcal(summary.overTarget)} over the adjusted target. Meal suggestions are now set to zero.</div> : null}
        </Card>

        <Card className="macro-card">
          <div className="card-heading"><div><p className="eyebrow">Macronutrients</p><h2>Today’s balance</h2></div><Link to="/settings/goals">Edit goals</Link></div>
          {summary.macros.protein.target === null ? <EmptyState icon={<Apple />} title="Calories-only mode" description="Turn on macro targets in Settings whenever you want more detail." /> : <div className="macro-list">{([
            ['Protein', summary.macros.protein, '#6D28D9'],
            ['Carbs', summary.macros.carbohydrates, '#16877E'],
            ['Fat', summary.macros.fat, '#E68A00'],
          ] as const).map(([label, values, color]) => { const macroPercent = values.target ? Math.min(100, (values.consumed / values.target) * 100) : 0; return <div className="macro-row" key={label}><div><span className="macro-dot" style={{ background: color }} /><strong>{label}</strong><span>{values.consumed} / {values.target} g</span></div><div className="progress-track"><i style={{ width: `${macroPercent}%`, background: color }} /></div><small>{values.remaining} g remaining</small></div> })}</div>}
          <div className="macro-card__note"><Sparkles /><span>Macro targets don’t increase with activity in this MVP.</span></div>
        </Card>
      </section>

      <section className="meals-section">
        <div className="section-heading"><div><p className="eyebrow">Meals</p><h2>Your day, meal by meal</h2></div><Button onClick={() => { useMarlovaStore.getState().resetDraft(); navigate('/log/category') }}><Plus /> Log a meal</Button></div>
        <div className="meal-category-grid">
          {(Object.keys(categoryMeta) as MealCategory[]).map((category) => {
            const meta = categoryMeta[category]
            const Icon = meta.icon
            const suggestion = summary.mealSuggestions[category]
            const categoryMeals = summary.meals.filter((meal) => meal.category === category)
            return <Card key={category} className="meal-category-card" >
              <button className="meal-category-card__header" onClick={() => { useMarlovaStore.getState().resetDraft(category); navigate('/log/photo') }}>
                <span className="meal-category-card__icon" style={{ color: meta.color, background: meta.tint }}><Icon /></span><span><strong>{categoryLabels[category]}</strong><small>{suggestion.recommendedFinal.toLocaleString()} kcal suggested final</small></span><Plus />
              </button>
              {categoryMeals.length ? <div className="logged-meals">{categoryMeals.map((meal) => { const analysis = meal.analyses.find((item) => item.id === meal.confirmedAnalysisId); return <Link to={`/meals/${meal.id}`} key={meal.id} className="logged-meal"><span className="meal-thumb"><Salad /></span><span><strong>{analysis?.description ?? meal.currentDescription}</strong><small>{new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' }).format(new Date(meal.loggedAt))}</small></span><b>{analysis?.totals.calories ?? 0}<small> kcal</small></b></Link>})}</div> : <button className="meal-empty" onClick={() => { useMarlovaStore.getState().resetDraft(category); navigate('/log/photo') }}><span>No {categoryLabels[category].toLowerCase()} logged yet</span><b>Add meal <ArrowRight /></b></button>}
              <div className="meal-category-card__footer"><span>Suggested remaining</span><strong>{suggestion.suggestedRemaining.toLocaleString()} kcal</strong></div>
            </Card>
          })}
        </div>
      </section>

      <Card className="activity-card">
        <div className="card-heading"><div className="activity-card__title"><span><Activity /></span><div><p className="eyebrow">Movement</p><h2>Activity</h2></div></div><Button variant="secondary" onClick={() => navigate('/activity/new')}><Plus /> Add activity</Button></div>
        {activityError ? <Notice tone="danger">{activityError}</Notice> : null}
        {summary.activities.length ? <div className="activity-list">{summary.activities.map((entry) => <div className="activity-list__entry" key={entry.id}><span className="activity-list__icon"><Activity /></span><div className="activity-list__details"><strong>{entry.name}</strong><small>{entry.durationMinutes ? `${entry.durationMinutes} min · ` : ''}{entry.affectsDailyTarget ? 'Added to target' : 'Not added to target'}</small></div><b className="activity-list__calories">+{entry.caloriesBurned} kcal</b><div className="activity-list__actions"><button type="button" aria-label={`Edit ${entry.name}`} onClick={() => navigate(`/activity/${entry.id}/edit`)}><Pencil /></button><button type="button" aria-label={`Delete ${entry.name}`} onClick={() => { setActivityError(''); setConfirmDeleteId(entry.id) }}><Trash2 /></button></div>{confirmDeleteId === entry.id ? <div className="activity-delete-confirm" role="alert"><span>Delete <strong>{entry.name}</strong>? It will be removed from your daily target.</span><div><Button size="sm" variant="ghost" disabled={removingId === entry.id} onClick={() => setConfirmDeleteId(null)}>Cancel</Button><Button size="sm" variant="danger" loading={removingId === entry.id} disabled={removingId === entry.id} onClick={() => void removeActivity(entry.id)}>Delete</Button></div></div> : null}</div>)}</div> : <div className="activity-empty"><span><Activity /></span><div><strong>No activity added</strong><p>Add only what you want reflected in today’s target.</p></div></div>}
      </Card>
      <footer className="today-footer"><span>Timezone: {summary.timezone}</span><span>Nutrition values are estimates, not medical advice.</span></footer>
    </div>
  )
}
