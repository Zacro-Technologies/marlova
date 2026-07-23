import { describe, expect, it } from 'vitest'
import { buildDailySummary, completedYears, getLocalDate, recommendGoals } from './nutrition'
import type { ActivityEntry, AnalysisVersion, Goals, Meal, MealCategory, Profile } from '../types'

const profile: Profile = {
  dateOfBirth: '1990-07-23',
  sexForEnergy: 'female',
  heightCm: 165,
  weightKg: 62,
  activityLevel: 'moderate',
  preferredUnits: 'metric',
  handLengthMm: null,
  palmWidthMm: null,
  handSetupSkipped: true,
  timezone: 'Asia/Tokyo',
}

const goals = (baseCalories = 2_000): Goals => ({
  id: 'goal', baseCalories, proteinG: 100, carbohydratesG: null, fatG: null,
  source: 'manual', formulaVersion: 'mifflin-st-jeor-v1', effectiveFrom: '2026-07-22',
})

function meal(category: MealCategory, calories: number, macros = { proteinG: 20, carbohydratesG: 30, fatG: 10 }): Meal {
  const analysis: AnalysisVersion = {
    id: crypto.randomUUID(), version: 1, type: 'initial', description: 'Test meal',
    totals: { calories, ...macros }, range: { caloriesMin: calories - 50, caloriesMax: calories + 50 },
    confidence: 'moderate', confidenceReasons: [], components: [], assumptions: [], clarificationQuestion: null,
    productMatches: [], promptVersion: 'meal-analysis-v1', schemaVersion: 1, model: 'test', createdAt: new Date().toISOString(),
  }
  return {
    id: crypto.randomUUID(), category, sourceType: 'prepared', status: 'confirmed',
    loggedAt: '2026-07-22T09:00:00+09:00', localDate: '2026-07-22', timezone: 'Asia/Tokyo',
    userDescription: '', currentDescription: analysis.description, productName: '', productBrand: '', productVariant: '',
    packageSize: '', imageKey: null, analyses: [analysis], currentAnalysisId: analysis.id,
    confirmedAnalysisId: analysis.id, createdAt: new Date().toISOString(),
  }
}

function activity(calories: number, affectsDailyTarget: boolean): ActivityEntry {
  return {
    id: crypto.randomUUID(), name: 'Walk', caloriesBurned: calories, durationMinutes: 30, notes: '',
    occurredAt: '2026-07-22T18:00:00+09:00', localDate: '2026-07-22', affectsDailyTarget,
  }
}

describe('goal recommendation', () => {
  it('derives completed years instead of storing a manually entered age', () => {
    expect(completedYears('1990-07-23', '2026-07-22')).toBe(35)
    expect(completedYears('1990-07-22', '2026-07-22')).toBe(36)
  })

  it('uses the versioned Mifflin–St Jeor recommendation and rounds to 50 kcal', () => {
    const result = recommendGoals(profile, '2026-07-22')
    expect(result.baseCalories % 50).toBe(0)
    expect(result.formulaVersion).toBe('mifflin-st-jeor-v1')
    expect(result.proteinG).toBe(74)
  })
})

describe('daily accounting and allocation', () => {
  it('allocates an empty 2,000 kcal day using the specified weights', () => {
    const result = buildDailySummary('2026-07-22', 'Asia/Tokyo', goals(), [], [])
    expect(result.remaining).toBe(2_000)
    expect(result.mealSuggestions.breakfast.suggestedRemaining).toBe(500)
    expect(result.mealSuggestions.lunch.suggestedRemaining).toBe(600)
    expect(result.mealSuggestions.dinner.suggestedRemaining).toBe(700)
    expect(result.mealSuggestions.snack.suggestedRemaining).toBe(200)
  })

  it('redistributes after breakfast exceeds its initial weighted share', () => {
    const result = buildDailySummary('2026-07-22', 'Asia/Tokyo', goals(), [meal('breakfast', 700)], [])
    expect(result.mealSuggestions.breakfast.suggestedRemaining).toBe(0)
    expect(Object.values(result.mealSuggestions).reduce((sum, item) => sum + item.suggestedRemaining, 0)).toBe(1_300)
  })

  it('is independent of logging order and neutral after target is exceeded', () => {
    const result = buildDailySummary('2026-07-22', 'Asia/Tokyo', goals(), [meal('dinner', 1_200), meal('lunch', 1_000)], [])
    expect(result.overTarget).toBe(200)
    expect(result.remaining).toBe(0)
    expect(Object.values(result.mealSuggestions).every((item) => item.suggestedRemaining === 0)).toBe(true)
  })

  it('adds only activities explicitly marked as affecting the target', () => {
    const result = buildDailySummary('2026-07-22', 'Asia/Tokyo', goals(), [], [activity(400, true), activity(250, false)])
    expect(result.activityCalories).toBe(400)
    expect(result.adjustedTarget).toBe(2_400)
  })

  it('keeps calorie accounting working when macro targets are disabled', () => {
    const calorieOnly = { ...goals(), proteinG: null, carbohydratesG: null, fatG: null }
    const result = buildDailySummary('2026-07-22', 'Asia/Tokyo', calorieOnly, [meal('lunch', 500)], [])
    expect(result.consumed).toBe(500)
    expect(result.macros.protein.remaining).toBeNull()
  })

  it('uses local calendar dates without UTC conversion', () => {
    expect(getLocalDate(new Date(2026, 6, 22, 23, 30))).toBe('2026-07-22')
  })
})
