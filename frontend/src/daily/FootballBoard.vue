<script setup lang="ts">
import { computed, ref, watch, onMounted, onBeforeUnmount } from 'vue'
import { VDialog, VCard, VProgressLinear } from 'vuetify/components'
import { useDisplay } from 'vuetify'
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
  half?: string | null; corners?: string | null; report?: string | null
  live?: boolean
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
const detail = ref<Match>()
type MatchDetail = {
  goals: { player:string; assist:string|null; minute:string; side:'home'|'away'; kind:'goal'|'penalty'|'own_goal' }[]
  players: { name:string; number:string|null; side:'home'|'away'; rating:number|null }[]
  ratingsAvailable:boolean; source:string
}
const matchData = ref<MatchDetail>()
const detailBusy = ref(false), detailFailed = ref(false), detailRefresh = ref(0)
const detailTab = ref<'goals'|'players'>('goals')
const { mdAndUp } = useDisplay()
const squadSide = ref<'home' | 'away'>('home')
const matchContent = ref<HTMLElement>()
function selectSquad(side: 'home' | 'away') {
  squadSide.value = side
  if (matchContent.value) matchContent.value.scrollTop = 0
}
watch(detail, () => { detailTab.value = 'goals'; selectSquad('home') })
watch([detail,detailRefresh], async ([game], _, cleanup) => {
  matchData.value = undefined
  detailFailed.value = false
  detailBusy.value = false
  const id = game?.report?.match(/-(\d+)\.html$/)?.[1]
  if (!game || !id) return
  const controller = new AbortController()
  cleanup(() => controller.abort())
  detailBusy.value = true
  try {
    const { data } = await api.get<MatchDetail>('/football/' + league.value.id + '/matches/' + id, { signal:controller.signal })
    if (!controller.signal.aborted) matchData.value = data
  } catch { if (!controller.signal.aborted) detailFailed.value = true }
  finally { if (!controller.signal.aborted) detailBusy.value = false }
})
const teams = ref<Team[]>([])
const loading = ref(false), failed = ref(false), refresh = ref(0), limit = ref(10)
let refreshTimer: ReturnType<typeof setInterval> | undefined
onMounted(() => {
  refreshTimer = setInterval(() => {
    if (!document.hidden && view.value === 'results' && !loading.value && !detail.value) refresh.value++
  }, 60000)
})
onBeforeUnmount(() => clearInterval(refreshTimer))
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

watch([league, view, refresh], async ([selected, tab], previous, onCleanup) => {
  const controller = new AbortController()
  onCleanup(() => controller.abort())
  loading.value = true
  failed.value = false
  const changedView = previous?.[0]?.id !== selected.id || previous?.[1] !== tab
  if (changedView) matches.value = []
  detail.value = undefined
  if (changedView) { teams.value = []; limit.value = 10 }
  try {
    const { data } = await api.get<Feed<Match> | Feed<Team>>(
      '/football/' + selected.id + '/' + tab, { signal: controller.signal },
    )
    if (controller.signal.aborted) return
    if (tab !== 'standings') matches.value = data.items as Match[]
    else teams.value = data.items as Team[]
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
      <template v-if="view !== 'standings'">
        <v-btn v-if="clubs.length" size="small" color="primary" class="mb-2" :aria-pressed="favoritesOnly"
          :variant="favoritesOnly ? 'flat' : 'tonal'" @click="favoritesOnly = !favoritesOnly; limit = 10">
          {{ favoritesOnly ? 'Xem tất cả' : 'Chỉ đội yêu thích' }}
        </v-btn>
        <p v-if="matches.length && !visibleMatches.length" class="message">Không có trận của đội yêu thích trong danh sách này.</p>
        <p v-else-if="!matches.length" class="message">{{ view === 'fixtures'
          ? 'Chưa có trận sắp tới được công bố giờ thi đấu.'
          : 'Chưa có trận đang diễn ra hoặc đã kết thúc trong danh sách của giải.' }}</p>
        <p v-if="view === 'results' && visibleMatches.some(game => game.live)" class="live-caption">Có trận đang diễn ra · Tự cập nhật mỗi phút, tỷ số có thể trễ theo nguồn.</p>
        <p v-else-if="view === 'fixtures'" class="timezone">Giờ Việt Nam (UTC+7)</p>
        <template v-for="(game, i) in visibleMatches.slice(0, limit)" :key="i">
          <h3 v-if="game.date !== visibleMatches[i - 1]?.date || game.round !== visibleMatches[i - 1]?.round">
            {{ game.date }} <span v-if="game.round">· {{ game.round }}</span>
          </h3>
          <button type="button" class="game" aria-haspopup="dialog" @click="detail = game" :class="{ followed: selectedClub(game.homeId) || selectedClub(game.awayId) }">
            <div class="club home" :class="{ winner: 'homeGoals' in game && game.homeGoals > game.awayGoals }">
              <ClubLogo :src="game.homeLogo" />{{ game.home }}
            </div>
            <strong v-if="'time' in game" class="kickoff">{{ game.time }}</strong>
            <strong v-else>{{ game.homeGoals }} – {{ game.awayGoals }}
              <small v-if="game.live" class="live-status">Đang diễn ra · {{ game.status }}</small>
              <small v-else-if="game.status !== 'FT'">{{ game.status }}</small>
            </strong>
            <div class="club" :class="{ winner: 'awayGoals' in game && game.awayGoals > game.homeGoals }">
              <ClubLogo :src="game.awayLogo" />{{ game.away }}
            </div>
          </button>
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
  <VDialog :model-value="!!detail" :max-width="detailTab === 'players' ? 760 : 520" aria-label="Chi tiết trận đấu" @update:model-value="detail = undefined">
    <VCard v-if="detail" class="match-sheet">
      <strong>{{ league.title }} · {{ detail.date }}</strong>
      <small>{{ detail.round }} {{ 'time' in detail ? '· Giờ Việt Nam' : '· ' + detail.status }}</small>
      <small v-if="detail.live" class="live-status">Đang diễn ra · Tỷ số chưa phải kết quả cuối</small>
      <div class="duel">
        <span><ClubLogo :src="detail.homeLogo" />{{ detail.home }}</span>
        <b>{{ 'time' in detail ? detail.time : detail.homeGoals + ' – ' + detail.awayGoals }}</b>
        <span><ClubLogo :src="detail.awayLogo" />{{ detail.away }}</span>
      </div>
      <div v-if="detail.half">Hiệp một · {{ detail.half }}</div>
      <div v-if="detail.corners">Phạt góc · {{ detail.corners }}</div>
      <div class="match-tabs" role="group" aria-label="Nội dung trận">
        <v-btn :variant="detailTab==='goals'?'flat':'text'" color="primary" :aria-pressed="detailTab==='goals'" @click="detailTab='goals'">Ghi bàn</v-btn>
        <v-btn :variant="detailTab==='players'?'flat':'text'" color="primary" :aria-pressed="detailTab==='players'" @click="detailTab='players'">Cầu thủ</v-btn>
      </div>
      <div v-if="detailTab === 'players' && matchData?.players.length && !mdAndUp" class="squad-tabs" role="group" aria-label="Chọn đội xem cầu thủ">
        <button v-for="side in (['home','away'] as const)" :key="side" type="button" :aria-pressed="squadSide === side" @click="selectSquad(side)"><ClubLogo :src="side === 'home' ? detail.homeLogo : detail.awayLogo" /><span>{{ side === 'home' ? detail.home : detail.away }}</span></button>
      </div>
      <div ref="matchContent" class="match-content">
        <v-progress-linear v-if="detailBusy" indeterminate color="primary" aria-label="Đang tải diễn biến" />
        <div v-else-if="detailFailed" role="alert" class="empty-detail">
          Chưa tải được diễn biến.
          <v-btn variant="text" color="primary" @click="detailRefresh++">Thử lại</v-btn>
        </div>
        <template v-else-if="matchData">
          <template v-if="detailTab==='goals'">
            <div v-for="(goal,i) in matchData.goals" :key="i" class="goal-row">
              <b class="goal-minute">{{ goal.minute }}′</b>
              <span>
                <strong>⚽ {{ goal.player }}</strong>
                <small>{{ goal.side==='home'?detail.home:detail.away }}<template v-if="goal.kind==='own_goal'"> · Phản lưới nhà</template><template v-else-if="goal.kind==='penalty'"> · Phạt đền</template></small>
                <small v-if="goal.assist">Kiến tạo · {{ goal.assist }}</small>
              </span>
            </div>
            <p v-if="!matchData.goals.length" class="empty-detail">{{ 'time' in detail ? 'Diễn biến sẽ có khi trận đấu bắt đầu.' : 'Nguồn chưa có diễn biến ghi bàn của trận này.' }}</p>
          </template>
          <template v-else>
            <small v-if="!matchData.ratingsAvailable" class="empty-detail">Nguồn chưa cung cấp điểm cầu thủ cho trận này.</small>
            <div class="squads-grid">
              <section v-for="side in (['home','away'] as const)" v-show="mdAndUp || squadSide === side" :key="side" class="squad-panel" :aria-label="'Cầu thủ ' + (side === 'home' ? detail.home : detail.away)">
                <div class="squad-heading"><ClubLogo :src="side === 'home' ? detail.homeLogo : detail.awayLogo" /><strong>{{ side==='home'?detail.home:detail.away }}</strong><small>{{ matchData.players.filter(p=>p.side===side).length }}</small></div>
                <div v-for="(player,i) in matchData.players.filter(p=>p.side===side)" :key="i" class="player-row">
                  <span class="shirt">{{ player.number ?? '–' }}</span>
                  <span class="player-name">{{ player.name }}</span>
                  <b v-if="player.rating!==null" class="rating">{{ player.rating.toFixed(1) }}</b>
                </div>
                <p v-if="!matchData.players.some(p=>p.side===side)" class="empty-detail">Nguồn chưa có đội hình của đội này.</p>
              </section>
            </div>
            <p v-if="!matchData.players.length" class="empty-detail">Chưa có đội hình cầu thủ.</p>
          </template>
        </template>
        <p v-else class="empty-detail">Chưa có dữ liệu chi tiết cho trận này.</p>
      </div>
      <small v-if="matchData" class="match-credit">Dữ liệu Bóng đá 24h</small>
      <v-btn color="primary" variant="tonal" @click="detail = undefined">Đóng</v-btn>
    </VCard>
  </VDialog>
</template>

<style scoped>
.squad-tabs { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:6px; padding:4px; border-radius:12px; background:var(--shade); }
.squad-tabs button { display:flex; align-items:center; justify-content:center; gap:7px; min-height:48px; padding:8px; min-width:0; color:var(--muted); border-radius:9px; }
.squad-tabs button span { overflow-wrap:anywhere; font-size:12px; font-weight:600; }
.squad-tabs button[aria-pressed=true] { color:var(--accent); background:var(--card); box-shadow:var(--shadow); }
.squads-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
.squad-panel { min-width:0; padding:0; margin:0; border:0; box-shadow:none; }
.squad-panel .squad-heading { display:flex; align-items:center; gap:7px; padding:10px 0; border-bottom:1px solid var(--line); background:var(--card); position:sticky; top:0; z-index:1; font-size:13px; }
.squad-heading strong { min-width:0; overflow-wrap:anywhere; }.squad-heading small { margin-left:auto; }
.player-name { min-width:0; overflow-wrap:anywhere; }.player-row .shirt { display:grid; place-items:center; min-height:28px; border-radius:6px; background:var(--shade); }
@media(max-width:959px) { .squads-grid { grid-template-columns:minmax(0,1fr); }.squad-panel .squad-heading { display:none; } }
.live-caption { font-size:11px; color:var(--muted); margin:8px 0; }
.live-status { color:rgb(var(--v-theme-error)); font-size:11px; font-weight:600; }
.game { width:100%; cursor:pointer }
.game:hover { background:var(--soft) }
.match-sheet { padding:20px; display:grid; gap:10px; text-align:center; overflow-y:auto }
.match-tabs { display:grid; grid-template-columns:1fr 1fr; gap:4px; border-bottom:1px solid var(--line); padding-bottom:8px }
.match-content { text-align:left; max-height:40dvh; overflow:auto; overscroll-behavior:contain; min-height:64px }
.goal-row { display:grid; grid-template-columns:48px minmax(0,1fr); gap:10px; padding:12px 0; align-items:start; border-bottom:1px solid var(--line) }
.goal-minute { background:var(--soft); color:var(--accent); border-radius:8px; text-align:center; padding:6px 2px; font-size:13px }
.goal-row strong { font-size:14px }
.squad-heading { display:block; font-size:14px; padding:12px 0 6px }
.player-row { display:flex; align-items:center; gap:10px; font-size:13px; padding:7px 0; border-bottom:1px solid var(--line) }
.shirt { width:28px; text-align:center; color:var(--muted); flex:none }
.rating { margin-left:auto; border-radius:6px; padding:3px 6px; color:var(--accent); background:var(--soft) }
.empty-detail { margin:0; padding:12px 0; font-size:13px; color:var(--muted) }
.match-credit { font-size:10px!important; text-align:right }
.match-sheet small { display:block; color:var(--muted) }
.duel { display:grid; grid-template-columns:1fr auto 1fr; align-items:center; background:var(--soft); border-radius:12px; padding:16px 4px; gap:6px }
.duel span { display:grid; justify-items:center; gap:6px; font-size:14px; overflow-wrap:anywhere }
.duel b { color:var(--accent); font-size:22px }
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
