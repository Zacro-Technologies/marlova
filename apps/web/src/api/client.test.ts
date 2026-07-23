import { describe, expect, it } from 'vitest'
import { normalizeAnalysis } from './client'

function analysisWith(clarificationQuestion: unknown) {
  return {
    id: 'analysis-1',
    version: 1,
    type: 'initial',
    description: 'Test meal',
    totals: { calories: 400, proteinG: 20, carbohydratesG: 40, fatG: 18 },
    range: { caloriesMin: 350, caloriesMax: 450 },
    confidence: 'moderate',
    confidenceReasons: [],
    components: [],
    assumptions: [],
    clarificationQuestion,
    productMatches: [],
    promptVersion: 'meal-analysis-v1',
    schemaVersion: 1,
    model: 'test-model',
    createdAt: '2026-07-23T00:00:00Z',
  } as unknown as Parameters<typeof normalizeAnalysis>[0]
}

describe('normalizeAnalysis', () => {
  it('extracts the question text from the structured API response', () => {
    const analysis = normalizeAnalysis(analysisWith({
      question: 'Was any dressing added?',
      materialImpact: 'moderate',
    }))

    expect(analysis.clarificationQuestion).toBe('Was any dressing added?')
  })

  it('keeps legacy question strings and ignores malformed values', () => {
    expect(normalizeAnalysis(analysisWith('  How much did you eat?  ')).clarificationQuestion).toBe('How much did you eat?')
    expect(normalizeAnalysis(analysisWith({ materialImpact: 'low' })).clarificationQuestion).toBeNull()
  })
})
