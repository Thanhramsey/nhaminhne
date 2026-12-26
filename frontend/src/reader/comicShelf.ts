import type { Progress, Series, Volume } from './comics'

export type ComicReadFilter = 'all' | 'unread' | 'reading' | 'last-page'
export type ComicVolumeSort = 'ascending' | 'descending'

const collator = new Intl.Collator('vi', { numeric: true, sensitivity: 'base' })

function normalize(value: string) {
  return value
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replaceAll('đ', 'd')
    .replace(/[^a-z0-9]+/g, ' ')
    .trim()
}

export function searchComicSeries(series: Series[], query: string): Series[] {
  const needle = normalize(query)
  return series.filter((item) => !needle || normalize(item.title).includes(needle))
}

export function filterComicVolumes(
  series: Series,
  progress: Progress[],
  query: string,
  readFilter: ComicReadFilter,
  sort: ComicVolumeSort,
): Volume[] {
  const needle = normalize(query)
  const pagesRead = new Map(
    progress.map((item) => [`${item.series}/${item.volume}`, item.page]),
  )

  return series.volumes
    .filter((volume) => {
      const page = Math.max(
        0,
        Math.min(pagesRead.get(`${series.slug}/${volume.slug}`) ?? 0, volume.pages),
      )
      const matchesText =
        !needle ||
        normalize(volume.title).includes(needle) ||
        normalize(volume.slug).includes(needle)
      const matchesProgress =
        readFilter === 'all' ||
        (readFilter === 'unread' && page === 0) ||
        (readFilter === 'reading' && page > 0 && page < volume.pages) ||
        (readFilter === 'last-page' && page >= volume.pages)

      return matchesText && matchesProgress
    })
    .sort((a, b) => collator.compare(a.title, b.title) * (sort === 'ascending' ? 1 : -1))
}
