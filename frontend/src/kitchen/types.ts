export type Ingredient = { name: string; quantity: number; unit: string }
export type Recipe = {
  id: number
  name: string
  method: string
  minutes: number
  servings: number
  ingredients: Ingredient[]
  created_by: number
  version: number
}
export type Meal = {
  id: number
  recipe_id: number
  day: string
  slot: string
  created_by: number
  version: number
}
export type Shopping = {
  id: number
  name: string
  quantity: number
  unit: string
  checked: boolean
  manual: boolean
  version: number
}
export type Kitchen = {
  recipes: Recipe[]
  meals: Meal[]
  shopping: Shopping[]
  week: string
}
export const slots = {
  breakfast: 'Bữa sáng',
  lunch: 'Bữa trưa',
  dinner: 'Bữa tối',
}
export const units = ['g', 'ml', 'quả', 'củ', 'bó', 'phần', 'miếng', 'thìa']
export function matching(
  recipes: Recipe[],
  name: string,
  ingredient: string,
  max: number,
) {
  const text = (v: string) =>
    v
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd')
      .toLowerCase()
  return recipes.filter(
    (r) =>
      text(r.name).includes(text(name)) &&
      r.minutes <= max &&
      r.ingredients.some((i) => text(i.name).includes(text(ingredient))),
  )
}
