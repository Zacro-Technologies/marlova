import { afterEach, describe, expect, it, vi } from 'vitest'
import { api, normalizeAnalysis } from './client'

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

describe('activity API', () => {
  afterEach(() => vi.unstubAllGlobals())

  it('persists edited activity fields with a patch request', async () => {
    const activity = {
      name: 'Evening walk',
      caloriesBurned: 225,
      durationMinutes: 42,
      notes: 'Longer route',
      occurredAt: '2026-07-23T10:00:00.000Z',
      localDate: '2026-07-23',
      affectsDailyTarget: false,
    }
    const fetchMock = vi.fn().mockResolvedValue({
      ok: true,
      status: 200,
      json: async () => ({ data: { id: 'activity-1', ...activity } }),
    })
    vi.stubGlobal('fetch', fetchMock)

    await api.updateActivity('activity-1', activity, 'Asia/Tokyo')

    expect(fetchMock).toHaveBeenCalledOnce()
    const [url, init] = fetchMock.mock.calls[0] as [string, RequestInit]
    expect(url).toBe('/api/v1/activities/activity-1')
    expect(init.method).toBe('PATCH')
    expect(JSON.parse(String(init.body))).toMatchObject({
      name: 'Evening walk',
      caloriesBurned: 225,
      timezone: 'Asia/Tokyo',
      affectsDailyTarget: false,
    })
  })
})
