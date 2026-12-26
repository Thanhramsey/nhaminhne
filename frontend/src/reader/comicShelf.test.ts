import { describe, expect, it } from 'vitest'
import {
  filterComicVolumes,
  searchComicSeries,
  type ComicReadFilter,
  type ComicVolumeSort,
} from './comicShelf'
import type { Progress, Series } from './comics'

const series: Series[] = [
  {
    slug: 'black-jack',
    title: 'Black Jack',
    volumes: [
      { slug: 'black-jack-10', title: 'Tập 10', pages: 100, version: 'a' },
      { slug: 'black-jack-2', title: 'Tập 2', pages: 100, version: 'b' },
      { slug: 'black-jack-1', title: 'Tập 1', pages: 100, version: 'c' },
    ],
  },
  {
    slug: 'jindo',
    title: 'Jindo',
    volumes: [{ slug: 'jindo-1', title: 'Tập 1', pages: 80, version: 'd' }],
  },
]

describe('comic shelf filtering', () => {
  it('searches the series list by series title only', () => {
    expect(searchComicSeries(series, 'black jack')).toEqual([series[0]])
    expect(searchComicSeries(series, 'black jack 2')).toEqual([])
  })

  it('searches volumes by title or slug inside a selected series', () => {
    expect(
      filterComicVolumes(series[0], [], 'black jack 2', 'all', 'ascending'),
    ).toEqual([series[0].volumes[1]])
  })

  it.each([
    ['unread', ['Tập 1']],
    ['reading', ['Tập 2']],
    ['last-page', ['Tập 10']],
  ] as Array<[ComicReadFilter, string[]]>)('filters read state %s', (readFilter, titles) => {
    const progress: Progress[] = [
      { series: 'black-jack', volume: 'black-jack-2', page: 45 },
      { series: 'black-jack', volume: 'black-jack-10', page: 100 },
    ]

    expect(
      filterComicVolumes(series[0], progress, '', readFilter, 'ascending').map(
        (volume) => volume.title,
      ),
    ).toEqual(titles)
  })

  it.each([
    ['ascending', ['Tập 1', 'Tập 2', 'Tập 10']],
    ['descending', ['Tập 10', 'Tập 2', 'Tập 1']],
  ] as Array<[ComicVolumeSort, string[]]>)('sorts volume numbers naturally: %s', (sort, titles) => {
    expect(
      filterComicVolumes(series[0], [], '', 'all', sort).map((volume) => volume.title),
    ).toEqual(titles)
  })
})
