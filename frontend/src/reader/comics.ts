import { api } from '../account/store'

export type Volume = { slug: string; title: string; pages: number; version: string }
export type Series = { slug: string; title: string; volumes: Volume[] }
export type Progress = { series: string; volume: string; page: number }
export type ComicBook = {
  series_title: string
  title: string
  direction: 'rtl' | 'ltr'
  version: string
  pages: [number, number][]
  page: number
}

export const pageUrl = (series: string, volume: string, version: string, page: number) =>
  `/api/v1/comics/${series}/${volume}/pages/${page}?v=${version}`

export async function loadShelf() {
  const { data } = await api.get<{ series: Series[]; progress: Progress[] }>('comics')
  return data
}
export async function loadVolume(series: string, volume: string) {
  const { data } = await api.get<ComicBook>(`comics/${series}/${volume}`)
  return data
}
export async function saveProgress(series: string, volume: string, page: number) {
  await api.put(`comics/${series}/${volume}/progress`, { page })
}
