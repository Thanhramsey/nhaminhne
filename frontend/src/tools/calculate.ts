export function calculate(
  principal: string,
  rate: string,
  months: string,
  people: string,
) {
  const p = Number(principal),
    r = Number(rate) / 1200,
    n = Number(months),
    count = Number(people)
  if (
    !Number.isSafeInteger(p) ||
    p < 1 ||
    p > 999999999999 ||
    !Number.isInteger(n) ||
    n < 1 ||
    n > 600 ||
    !Number.isFinite(r) ||
    r < 0 ||
    r > 0.025
  )
    return null
  const compound = Math.round(p * Math.pow(1 + r, n) - p)
  if (!Number.isSafeInteger(compound)) return null
  const payment = r ? (p * r) / (1 - Math.pow(1 + r, -n)) : p / n
  return {
    simple: Math.round(p * r * n),
    compound,
    payment: Math.round(payment),
    first: Math.round(p / n + p * r),
    last: Math.round(p / n + (p / n) * r),
    interest: Math.round((p * r * (n + 1)) / 2),
    split:
      Number.isInteger(count) && count > 0 && count <= 100
        ? { base: Math.floor(p / count), extra: p % count }
        : null,
  }
}
