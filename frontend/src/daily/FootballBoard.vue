<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { VProgressLinear } from 'vuetify/components'
import { mdiRefresh, mdiStar, mdiStarOutline } from '@mdi/js'
import { usePersonalAlerts, type Club } from '../reminders/personalAlerts'
import { api } from '../account/store'
import ClubLogo from './ClubLogo.vue'

const leagues = [
  { id: 'epl', title: 'Ngoại hạng Anh', short: 'NHA' },
  { id: 'ucl', title: 'Cúp C1', short: 'Cúp C1' },
  { id: 'vleague', title: 'V.League', short: 'V.League' },
] as const
type Match = {
  homeId: number | null; awayId: number | null
  date: string; round: string; home: string; away: string
  homeLogo: string | null; awayLogo: string | null
} & ({ time: string; kickoff: number } | { status: string; homeGoals: number; awayGoals: number })
type Team = {
  clubId: number | null
  rank: number; name: string; logo: string | null; played: number; won: number; drawn: number
  lost: number; difference: number; points: number
}
type Feed<T> = { items: T[]; source: string; checked: string }

const league = ref<(typeof leagues)[number]>(leagues[0])
const props = defineProps<{ fixtures?: boolean }>()
const view = ref<'results' | 'fixtures' | 'standings'>(props.fixtures ? 'fixtures' : 'results')
const matches = ref<Match[]>([])
const teams = ref<Team[]>([])
const checked = ref(''), source = ref('')
const loading = ref(false), failed = ref(false), refresh = ref(0), limit = ref(10)
const { settings, error: alertError, busy, save, load } = usePersonalAlerts()
const favoritesOnly = ref(!!props.fixtures)
const clubs = computed(() => settings.value?.clubs ?? [])
const selectedClub = (id: number | null) => clubs.value.some(c => c.id === id)
const visibleMatches = computed(() => favoritesOnly.value && clubs.value.length
  ? matches.value.filter(game => selectedClub(game.homeId) || selectedClub(game.awayId))
  : matches.value)
const options = computed(() => {
  const choices = new Map(clubs.value.map(c => [c.id, c]))
  for (const team of teams.value) if (team.clubId) choices.set(team.clubId, { id: team.clubId, name: team.name })
  for (const game of matches.value) {
    if (game.homeId) choices.set(game.homeId, { id: game.homeId, name: game.home })
    if (game.awayId) choices.set(game.awayId, { id: game.awayId, name: game.away })
  }
  return [...choices.values()]
})
function updateClubs(next: Club[]) {
  if (!next.length) favoritesOnly.value = false
  void save(next.length ? { clubs: next } : { clubs: [], football_minutes: null })
}
function toggleTeam(team: Team) {
  if (!team.clubId) return
  updateClubs(selectedClub(team.clubId) ? clubs.value.filter(c => c.id !== team.clubId)
    : [...clubs.value, { id: team.clubId, name: team.name }])
}

watch([league, view, refresh], async ([selected, tab], _, onCleanup) => {
  const controller = new AbortController()
  onCleanup(() => controller.abort())
  loading.value = true
  failed.value = false
  matches.value = []
  teams.value = []
  checked.value = source.value = ''
  limit.value = 10
  try {
    const { data } = await api.get<Feed<Match> | Feed<Team>>(
      '/football/' + selected.id + '/' + tab, { signal: controller.signal },
    )
    if (controller.signal.aborted) return
    if (tab !== 'standings') matches.value = data.items as Match[]
    else teams.value = data.items as Team[]
    checked.value = data.checked
    source.value = data.source
  } catch {
    if (!controller.signal.aborted) failed.value = true
  } finally {
    if (!controller.signal.aborted) loading.value = false
  }
}, { immediate: true })
</script>

<template>
  <div class="football">
    <div class="controls">
      <div class="leagues" role="group" aria-label="Giải đấu">
        <button v-for="item in leagues" :key="item.id" type="button"
          :aria-pressed="league.id === item.id" :aria-label="item.title" @click="league = item">
          <span class="full">{{ item.title }}</span><span class="short">{{ item.short }}</span>
        </button>
      </div>
      <div class="views">
        <button type="button" :aria-pressed="view === 'results'" @click="view = 'results'">Kết quả</button>
        <button type="button" :aria-pressed="view === 'fixtures'" @click="view = 'fixtures'">Lịch thi đấu</button>
        <button type="button" aria-label="Bảng xếp hạng" :aria-pressed="view === 'standings'" @click="view = 'standings'">
          <span class="full">Bảng xếp hạng</span><span class="short">BXH</span>
        </button>
        <v-btn icon variant="text" aria-label="Làm mới" :disabled="loading" @click="refresh++">
          <v-icon :icon="mdiRefresh" size="20" />
        </v-btn>
      </div>
    </div>
    <details class="favorites">
      <summary><v-icon :icon="mdiStar" color="#d98b00" size="19" /> Đội yêu thích · {{ clubs.length }}</summary>
      <div v-if="alertError" role="alert">{{ alertError }} <v-btn variant="text" @click="load">Thử lại</v-btn></div>
      <template v-if="settings">
        <v-select label="Chọn đội từ danh sách hiện tại" multiple chips closable-chips return-object
          density="compact" item-title="name" item-value="id" :items="options" :model-value="clubs"
          :disabled="busy || !settings.ready" @update:model-value="updateClubs" />
        <v-select v-if="clubs.length" class="mt-4" label="Nhắc trước giờ bóng lăn" density="compact"
          :model-value="settings.football_minutes ?? 0" :disabled="busy || !settings.ready"
          :items="[{title:'Tắt nhắc',value:0},{title:'15 phút',value:15},{title:'30 phút',value:30}]"
          @update:model-value="save({ football_minutes: $event || null })" />
        <small v-if="!settings.ready">Máy chủ chưa cập nhật bảng tùy chọn nhắc.</small>
        <small v-else-if="settings.football_minutes && !settings.pushReady">Push chưa sẵn sàng. Kiểm tra mục Thông báo trên thiết bị.</small>
        <small v-else>Chọn thêm đội ở BXH. Nhắc áp dụng cho cả ba giải.</small>
      </template>
    </details>
    <v-progress-linear v-if="loading" indeterminate color="primary" aria-label="Đang tải" />
    <div v-if="failed" role="alert" class="message">
      Chưa tải được dữ liệu {{ league.title }}.
      <v-btn variant="text" color="primary" @click="refresh++">Thử lại</v-btn>
    </div>
    <template v-else-if="!loading">
      <div class="meta">
        <a :href="source" target="_blank" rel="noopener noreferrer">Bóng đá 24h ↗</a>
        <span>Lấy lúc {{ checked }}</span>
      </div>
      <template v-if="view !== 'standings'">
        <v-btn v-if="clubs.length" size="small" color="primary" class="mb-2" :aria-pressed="favoritesOnly"
          :variant="favoritesOnly ? 'flat' : 'tonal'" @click="favoritesOnly = !favoritesOnly; limit = 10">
          {{ favoritesOnly ? 'Xem tất cả' : 'Chỉ đội yêu thích' }}
        </v-btn>
        <p v-if="matches.length && !visibleMatches.length" class="message">Không có trận của đội yêu thích trong danh sách này.</p>
        <p v-else-if="!matches.length" class="message">{{ view === 'fixtures'
          ? 'Chưa có trận sắp tới được công bố giờ thi đấu.'
          : 'Chưa có trận kết thúc trong danh sách của giải.' }}</p>
        <p v-else-if="view === 'fixtures'" class="timezone">Giờ Việt Nam (UTC+7)</p>
        <template v-for="(game, i) in visibleMatches.slice(0, limit)" :key="i">
          <h3 v-if="game.date !== visibleMatches[i - 1]?.date || game.round !== visibleMatches[i - 1]?.round">
            {{ game.date }} <span v-if="game.round">· {{ game.round }}</span>
          </h3>
          <div class="game" :class="{ followed: selectedClub(game.homeId) || selectedClub(game.awayId) }">
            <div class="club home" :class="{ winner: 'homeGoals' in game && game.homeGoals > game.awayGoals }">
              <ClubLogo :src="game.homeLogo" />{{ game.home }}
            </div>
            <strong v-if="'time' in game" class="kickoff">{{ game.time }}</strong>
            <strong v-else>{{ game.homeGoals }} – {{ game.awayGoals }}
              <small v-if="game.status !== 'FT'">{{ game.status }}</small>
            </strong>
            <div class="club" :class="{ winner: 'awayGoals' in game && game.awayGoals > game.homeGoals }">
              <ClubLogo :src="game.awayLogo" />{{ game.away }}
            </div>
          </div>
        </template>
        <v-btn v-if="limit < visibleMatches.length" block color="primary" variant="text" @click="limit += 10">Xem thêm trận</v-btn>
      </template>
      <template v-else>
        <p v-if="league.id === 'ucl'" class="phase">Xếp hạng giai đoạn vòng bảng</p>
        <table :aria-label="'Bảng xếp hạng ' + league.title">
          <thead><tr>
            <th>#</th><th>Đội</th><th>Trận</th>
            <th class="full">Thắng</th><th class="full">Hòa</th><th class="full">Thua</th>
            <th title="Hiệu số">HS</th><th>Điểm</th>
          </tr></thead>
          <tbody>
            <tr v-for="team in teams" :key="team.rank">
              <td>{{ team.rank }}</td>
              <td><button type="button" class="club follow-team" :disabled="busy || !settings?.ready || !team.clubId"
                :aria-label="'Yêu thích ' + team.name" :aria-pressed="selectedClub(team.clubId)" @click="toggleTeam(team)">
                <ClubLogo :src="team.logo" />{{ team.name }}
                <v-icon v-if="team.clubId" :icon="selectedClub(team.clubId) ? mdiStar : mdiStarOutline"
                  :color="selectedClub(team.clubId) ? '#d98b00' : undefined" size="17" />
              </button></td>
              <td>{{ team.played }}</td>
              <td class="full">{{ team.won }}</td><td class="full">{{ team.drawn }}</td><td class="full">{{ team.lost }}</td>
              <td>{{ team.difference > 0 ? '+' : '' }}{{ team.difference }}</td><td>{{ team.points }}</td>
            </tr>
          </tbody>
        </table>
      </template>
    </template>
  </div>
</template>

<style scoped>
.football { font-size: 14px; color: var(--ink); font-variant-numeric: tabular-nums; }
.favorites summary { cursor: pointer; padding: 13px 0; font-weight: 600; }
.favorites[open] summary { margin-bottom: 6px; }
.favorites small { display: block; margin: 8px 0; color: var(--muted); }
.followed { background: var(--shade); border-radius: 8px; }
.follow-team { width: 100%; text-align: left; }
.follow-team .v-icon { margin-left: auto; }
td:has(.follow-team) { padding-block: 0; }
.controls { position: sticky; top: -18px; z-index: 1; background: var(--card); padding-top: 4px; }
.leagues, .views { display: grid; grid-template-columns: 1.3fr 1fr 1fr; }
.leagues { padding: 4px; background: var(--shade); border-radius: 12px; }
button[aria-pressed] { min-height: 44px; font-weight: 600; color: var(--muted); }
.leagues [aria-pressed=true] { background: var(--accent); color: rgb(var(--v-theme-on-primary)); border-radius: 9px; }
.views { grid-template-columns: 1fr 1.2fr 1.5fr auto; border-bottom: 1px solid var(--line); }
.views [aria-pressed=true] { color: var(--accent); box-shadow: inset 0 -3px var(--accent); }
.meta { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 4px; padding: 12px 0; font-size: 12px; color: var(--muted); }
.meta a { color: var(--accent); }
h3, .phase { background: var(--soft); color: var(--accent); border-radius: 7px; padding: 7px 10px; margin: 0; font-size: 13px; }
.game { display: grid; grid-template-columns: 1fr auto 1fr; gap: 10px; align-items: center; padding: 12px 0; }
.game + .game { border-top: 1px solid var(--line); }
.club { display: flex; gap: 7px; align-items: center; overflow-wrap: anywhere; min-width: 0; }
.home { flex-direction: row-reverse; text-align: right; }
.timezone { margin: 0 0 10px; color: var(--muted); font-size: 12px; }
.game .kickoff { background: var(--soft); color: var(--accent); }
.game strong { padding: 5px 9px; background: var(--shade); border-radius: 7px; text-align: center; }
.game small { display: block; }
.winner, td:nth-child(2) { font-weight: 600; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
td, th { text-align: center; padding: 10px 4px; border-bottom: 1px solid var(--line); }
th { color: var(--muted); font-size: 12px; }
:is(td, th):nth-child(2) { text-align: left; }
td:last-child { font-weight: 700; color: var(--accent); }
tbody tr:first-child { background: var(--soft); }
.message { margin: 16px 0; text-align: center; }
.short { display: none; }
@media (max-width: 599px) {
  .controls { top: -13px; }
  .football { font-size: 13px; }
  .leagues { grid-template-columns: repeat(3, 1fr); }
  .views { grid-template-columns: 1fr 1.3fr .7fr auto; }
  .game .club { flex-direction: column; text-align: center; gap: 4px; }
  td .club { gap: 4px; }
  .short { display: inline; }
  .full { display: none; }
  .game { gap: 6px; }
  td, th { padding-inline: 3px; }
}
</style>
