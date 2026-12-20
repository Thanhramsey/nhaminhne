import { watch, onBeforeUnmount, type Ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { min, max, today } from './dates'
import type { Module } from '../tools/config'

type State = {
  tab: string
  view: 'month' | 'day' | 'zodiac'
  selected: string
  showDay: boolean
  registryModule: Module | undefined
}
type Fields = { [K in keyof State]: Ref<State[K]> }
export function useShellHistory(
  fields: Fields,
  scope: 'personal' | 'household' | 'family_group',
  screens: string[],
  restored: () => void,
) {
  const route = useRoute(),
    router = useRouter()
  let writing = 0,
    disposed = false
  const modules: Module[] =
    scope === 'family_group'
      ? ['people']
      : scope === 'household'
        ? ['assets', 'vehicles', 'bills']
        : ['bills']
  const allowed = screens.filter(
    (s) =>
      s !== 'kitchen' && !(
        scope === 'family_group' &&
        [
          'finance',
          'savings',
          'installments',
          'debts',
          'kitchen',
          'items',
          'contacts',
          'trips',
          'countdowns',
          'documents',
        ].includes(s)
      ) &&
      !(scope !== 'family_group' && s === 'activities') &&
      !(scope !== 'personal' && s === 'debts') &&
      !(
        scope !== 'household' &&
        ['kitchen', 'items', 'contacts', 'trips', 'countdowns'].includes(s)
      ),
  )
  function read(): State {
    return {
      tab: fields.tab.value,
      view: fields.view.value,
      selected: fields.selected.value,
      showDay: fields.showDay.value,
      registryModule: fields.registryModule.value,
    }
  }
  function decode(hash: string): State {
    const p = new URLSearchParams(hash.slice(1))
    const tab = allowed.includes(p.get('screen') || '')
      ? p.get('screen')!
      : 'home'
    const date = p.get('date') || ''
    const validDate =
      /^\d{4}-\d{2}-\d{2}$/.test(date) &&
      date >= min &&
      date <= max &&
      Number.isFinite(new Date(date).getTime()) &&
      new Date(date).toISOString().slice(0, 10) === date
    const module = p.get('module') as Module
    return {
      tab,
      view:
        tab === 'month' && ['day', 'zodiac'].includes(p.get('view') || '')
          ? (p.get('view') as State['view'])
          : 'month',
      selected: validDate ? date : today(),
      showDay: tab === 'month' && p.get('detail') === '1',
      registryModule:
        tab === 'registry'
          ? modules.includes(module)
            ? module
            : modules[0]
          : undefined,
    }
  }
  function encode(s: State) {
    const p = new URLSearchParams()
    if (s.tab !== 'home') p.set('screen', s.tab)
    if (s.tab === 'month') {
      if (s.view !== 'month') p.set('view', s.view)
      p.set('date', s.selected)
      if (s.showDay && s.view === 'month') p.set('detail', '1')
    }
    if (s.tab === 'registry') p.set('module', s.registryModule || modules[0])
    return p.size ? '#' + p.toString() : ''
  }
  function apply(s: State) {
    const previous = read()
    fields.tab.value = s.tab
    fields.view.value = s.view
    fields.selected.value = s.selected
    fields.showDay.value = s.showDay
    fields.registryModule.value = s.registryModule
    if (
      previous.tab === 'registry' &&
      s.tab === 'registry' &&
      previous.registryModule !== s.registryModule
    )
      restored()
  }
  const initial = decode(route.hash)
  const query = { ...route.query }
  if ('inbox' in query) {
    initial.tab = 'inbox'
    delete query.inbox
  }
  apply(initial)
  let last = read()
  if (route.hash !== encode(initial) || 'inbox' in route.query) {
    writing++
    router.replace({ path: '/', query, hash: encode(initial) }).finally(() => {
      writing--
      drain()
    })
  }
  watch(
    () => route.hash,
    (hash) => {
      if (writing || disposed || hash === encode(read())) return
      apply(decode(hash))
      last = read()
    },
  )
  let pending: { hash: string; replace: boolean } | undefined
  function drain() {
    if (writing || disposed || !pending) return
    const job = pending
    pending = undefined
    writing++
    router[job.replace ? 'replace' : 'push']({
      path: '/',
      query: route.query,
      hash: job.hash,
    }).finally(() => {
      writing--
      if (pending) drain()
      else if (!disposed && route.hash !== encode(read())) {
        apply(decode(route.hash))
        last = read()
      }
    })
  }
  const stop = watch(
    () => encode(read()),
    (hash) => {
      if (disposed || (!writing && hash === route.hash)) {
        last = read()
        return
      }
      const next = read()
      // Month arrows update the current screen; Back returns to the previous screen.
      const dateOnly =
        next.tab === last.tab &&
        next.view === last.view &&
        next.showDay === last.showDay &&
        next.registryModule === last.registryModule
      last = next
      pending = { hash, replace: dateOnly }
      drain()
    },
    { flush: 'post' },
  )
  onBeforeUnmount(() => {
    disposed = true
    stop()
  })
}
