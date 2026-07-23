export type MealCategory = 'breakfast' | 'lunch' | 'dinner' | 'snack'
export type SourceType = 'prepared' | 'commercial'
export type Confidence = 'high' | 'moderate' | 'low'
export type UnitSystem = 'metric' | 'imperial'
export type ActivityLevel = 'low' | 'moderate' | 'high'
export type SexForEnergy = 'female' | 'male'

export interface UserAccount {
  id: string
  email: string
  emailVerified: boolean
  onboardingStep: 'profile' | 'goals' | 'hand' | 'tutorial' | 'completed'
}

export interface Profile {
  dateOfBirth: string
  sexForEnergy: SexForEnergy
  heightCm: number
  weightKg: number
  activityLevel: ActivityLevel
  preferredUnits: UnitSystem
  handLengthMm: number | null
  palmWidthMm: number | null
  handSetupSkipped: boolean
  timezone: string
}

export interface Goals {
  id: string
  baseCalories: number
  proteinG: number | null
  carbohydratesG: number | null
  fatG: number | null
  source: 'recommended' | 'manual'
  formulaVersion: 'mifflin-st-jeor-v1'
  effectiveFrom: string
}

export interface NutritionTotals {
  calories: number
  proteinG: number
  carbohydratesG: number
  fatG: number
}

export interface MealComponent {
  id: string
  name: string
  quantity: string
  estimatedGrams: number
  preparation: string | null
  sourceType: 'observed' | 'user_provided' | 'manufacturer' | 'database' | 'estimated'
  nutrition: NutritionTotals
  confidence: Confidence
}

export interface ProductMatch {
  id: string
  name: string
  brand: string
  variant: string | null
  serving: string
  matchConfidence: 'likely_match' | 'possible_match' | 'not_confirmed'
  publisher: string
  sourceUrl: string | null
  confirmedByUser: boolean
}

export interface AnalysisVersion {
  id: string
  version: number
  type: 'initial' | 'refinement' | 'manual'
  description: string
  totals: NutritionTotals
  range: { caloriesMin: number; caloriesMax: number }
  confidence: Confidence
  confidenceReasons: string[]
  components: MealComponent[]
  assumptions: string[]
  clarificationQuestion: string | null
  productMatches: ProductMatch[]
  promptVersion: 'meal-analysis-v1'
  schemaVersion: 1
  model: string
  createdAt: string
}

export interface Meal {
  id: string
  category: MealCategory
  sourceType: SourceType
  status: 'draft' | 'uploaded' | 'analyzing' | 'needs_review' | 'confirmed' | 'failed' | 'deleted'
  loggedAt: string
  localDate: string
  timezone: string
  userDescription: string
  currentDescription: string
  productName: string
  productBrand: string
  productVariant: string
  packageSize: string
  imageKey: string | null
  analyses: AnalysisVersion[]
  currentAnalysisId: string | null
  confirmedAnalysisId: string | null
  createdAt: string
}

export interface ActivityEntry {
  id: string
  name: string
  caloriesBurned: number
  durationMinutes: number | null
  notes: string
  occurredAt: string
  localDate: string
  affectsDailyTarget: boolean
}

export interface MealDraft {
  id: string
  category: MealCategory | null
  sourceType: SourceType | null
  imageKey: string | null
  imageHash: string | null
  imageWidth: number | null
  imageHeight: number | null
  imageBytes: number | null
  userDescription: string
  productName: string
  productBrand: string
  productVariant: string
  packageSize: string
  createdAt: string
}

export interface DailySummary {
  date: string
  timezone: string
  baseTarget: number
  activityCalories: number
  adjustedTarget: number
  consumed: number
  remaining: number
  overTarget: number
  macros: {
    protein: { target: number | null; consumed: number; remaining: number | null }
    carbohydrates: { target: number | null; consumed: number; remaining: number | null }
    fat: { target: number | null; consumed: number; remaining: number | null }
  }
  mealSuggestions: Record<MealCategory, { consumed: number; recommendedFinal: number; suggestedRemaining: number }>
  meals: Meal[]
  activities: ActivityEntry[]
}
