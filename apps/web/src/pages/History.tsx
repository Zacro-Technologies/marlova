import { CalendarDays, ChevronDown, Clock3, Filter, History as HistoryIcon, Package, Salad, Search, SlidersHorizontal, Utensils } from 'lucide-react'
import { useMemo, useState } from 'react'
import { Link } from 'react-router-dom'
import { Card, EmptyState, Input, PageHeader, Select } from '../components/UI'
import { categoryLabels } from '../lib/nutrition'
import { useMarlovaStore } from '../store'
import type { MealCategory, SourceType } from '../types'

export function HistoryPage() {
  const meals = useMarlovaStore((state) => state.meals)
  const [query, setQuery] = useState('')
  const [category, setCategory] = useState<MealCategory | 'all'>('all')
  const [source, setSource] = useState<SourceType | 'all'>('all')
  const [startDate, setStartDate] = useState('')
  const [endDate, setEndDate] = useState('')
  const visible = useMemo(() => meals.filter((meal) => {
    if (meal.status !== 'confirmed') return false
    const analysis = meal.analyses.find((item) => item.id === meal.confirmedAnalysisId)
    return (!query || analysis?.description.toLowerCase().includes(query.toLowerCase())) && (category === 'all' || meal.category === category) && (source === 'all' || meal.sourceType === source) && (!startDate || meal.localDate >= startDate) && (!endDate || meal.localDate <= endDate)
  }).sort((a, b) => b.loggedAt.localeCompare(a.loggedAt)), [meals, query, category, source, startDate, endDate])
  const groups = useMemo(() => {
    const grouped = visible.reduce<Record<string, typeof visible>>((result, meal) => {
      result[meal.localDate] = [...(result[meal.localDate] ?? []), meal]
      return result
    }, {})
    return Object.entries(grouped)
  }, [visible])

  return <div className="page history-page"><PageHeader eyebrow="Your meal record" title="History" description="Review, filter, and update previously saved meals." />
    <Card className="history-filters"><div className="history-search"><Search /><Input value={query} onChange={(event) => setQuery(event.target.value)} placeholder="Search meal descriptions" /></div><label><Filter /> Category<Select value={category} onChange={(event) => setCategory(event.target.value as MealCategory | 'all')}><option value="all">All meals</option><option value="breakfast">Breakfast</option><option value="lunch">Lunch</option><option value="dinner">Dinner</option><option value="snack">Snacks</option></Select></label><label><SlidersHorizontal /> Source<Select value={source} onChange={(event) => setSource(event.target.value as SourceType | 'all')}><option value="all">All sources</option><option value="prepared">Prepared</option><option value="commercial">Commercial</option></Select></label><details><summary><CalendarDays /> Date range <ChevronDown /></summary><div><label>From<Input type="date" value={startDate} onChange={(event) => setStartDate(event.target.value)} /></label><label>To<Input type="date" value={endDate} onChange={(event) => setEndDate(event.target.value)} /></label></div></details></Card>
    <div className="history-summary"><span><HistoryIcon /> {visible.length} {visible.length === 1 ? 'meal' : 'meals'}</span>{category !== 'all' || source !== 'all' || query || startDate || endDate ? <button onClick={() => { setQuery(''); setCategory('all'); setSource('all'); setStartDate(''); setEndDate('') }}>Clear filters</button> : null}</div>
    {groups.length ? <div className="history-groups">{groups.map(([date, dateMeals]) => <section key={date}><header><strong>{new Intl.DateTimeFormat(undefined, { weekday: 'long', month: 'long', day: 'numeric' }).format(new Date(`${date}T12:00:00`))}</strong><span>{dateMeals?.reduce((sum, meal) => sum + (meal.analyses.find((item) => item.id === meal.confirmedAnalysisId)?.totals.calories ?? 0), 0).toLocaleString()} kcal</span></header><Card>{dateMeals?.map((meal) => { const analysis = meal.analyses.find((item) => item.id === meal.confirmedAnalysisId); return <Link key={meal.id} to={`/meals/${meal.id}`} className="history-meal"><span className={meal.sourceType === 'commercial' ? 'history-meal__icon is-commercial' : 'history-meal__icon'}>{meal.sourceType === 'commercial' ? <Package /> : <Salad />}</span><div><strong>{analysis?.description ?? meal.currentDescription}</strong><span><b>{categoryLabels[meal.category]}</b><small><Clock3 /> {new Intl.DateTimeFormat(undefined, { hour: 'numeric', minute: '2-digit' }).format(new Date(meal.loggedAt))}</small><small>{meal.sourceType === 'prepared' ? 'Prepared meal' : 'Commercial product'}</small></span></div><div><strong>{analysis?.totals.calories ?? 0} <small>kcal</small></strong>{analysis ? <span>{analysis.totals.proteinG} g protein</span> : null}</div></Link>})}</Card></section>)}</div> : <Card><EmptyState icon={<Utensils />} title="No meals match" description="Try changing your filters, or log a new meal to start your history." /></Card>}
  </div>
}
