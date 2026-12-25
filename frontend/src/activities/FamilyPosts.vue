<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { VCard, VDialog, VTextarea } from 'vuetify/components'
import { mdiPlus, mdiRefresh, mdiPencilOutline, mdiDeleteOutline, mdiCommentOutline, mdiClose, mdiMagnify } from '@mdi/js'
import axios from 'axios'
import { api, useAccount } from '../account/store'
import { useConfirmation } from '../shared/confirmation'
import PostMediaEditor, { type PostFile } from './PostMediaEditor.vue'
import JournalMedia from '../children/JournalMedia.vue'

type Post = { id:number; author_id:number; author:string; body:string; version:number; created_at:string; can_edit:boolean; photos:PostFile[] }
type Reply = Omit<Post,'version'>
type Page<T> = { items:T[]; next:number|null; media_limits?:{part_bytes:number} }
const account = useAccount(), ask = useConfirmation()
const groups = computed(()=>account.profile?.spaces.filter(s=>s.type==='family_group') ?? [])
const family = ref(account.profile?.active.type==='family_group'?account.profile.active.id:groups.value[0]?.id)
const groupName = computed(()=>groups.value.find(g=>g.id===family.value)?.name ?? '')
const posts = ref<Post[]>([]), next = ref<number|null>(null)
const busy = ref(false), failure = ref(''), query = ref(''), author = ref<number>()
const partBytes=ref(0), mediaEditor=ref<InstanceType<typeof PostMediaEditor>>(), mediaReady=ref(true), mediaCount=ref(0), draftKey=ref(0)
const authorName = ref(''), refresh = ref(0)
const mine = computed(()=>author.value===account.profile?.user.id)
const stamp = (value:string) => new Date(value).toLocaleString('vi-VN',{timeZone:'Asia/Ho_Chi_Minh',day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'})
const message = (e:unknown) => axios.isAxiosError(e) && e.response?.status===409 ? 'Nội dung đã thay đổi. Hãy tải lại trước khi sửa.' :
  axios.isAxiosError(e) && [403,404].includes(e.response?.status ?? 0) ? 'Bạn không còn quyền với nội dung này. Hãy tải lại.' :
  axios.isAxiosError(e) && e.response?.status===503 ? 'Mục đăng tin chưa sẵn sàng. Hãy thử lại sau.' : 'Chưa lưu hoặc tải được nội dung. Hãy kiểm tra kết nối.'
let read:AbortController|undefined, repliesRead:AbortController|undefined, debounce=0
function search() { clearTimeout(debounce); debounce=window.setTimeout(()=>refresh.value++,350) }
watch([family,author,refresh],()=>{ void load(false) },{immediate:true})
async function load(more:boolean) {
  read?.abort()
  if (!family.value) return
  const current = read = new AbortController()
  busy.value = true; failure.value = ''
  if (!more) { posts.value=[]; next.value=null }
  try {
    const {data} = await api.get<Page<Post>>('/families/'+family.value+'/posts',{signal:current.signal,params:{before:more?next.value:undefined,author:author.value,q:query.value||undefined}})
    if (!current.signal.aborted) { posts.value=more?[...posts.value,...data.items]:data.items; next.value=data.next;partBytes.value=data.media_limits?.part_bytes??0 }
  } catch(e) { if (!current.signal.aborted) failure.value=message(e) }
  finally { if (!current.signal.aborted) busy.value=false }
}
const editing = ref(false), target = ref<Post>(), body = ref(''), saving = ref(false), formError = ref(''), requestId = ref('')
function compose(post?:Post) {
  if(saving.value) return
  target.value=post; body.value=post?.body??''; requestId.value=crypto.randomUUID(); formError.value=''; mediaCount.value=post?.photos?.length??0;mediaReady.value=true;draftKey.value++;editing.value=true
}
async function save() {
  if (saving.value || !mediaReady.value || (!body.value.trim()&&!mediaCount.value) || !family.value) return
  saving.value=true; formError.value=''
  try {
    const root='/families/'+family.value+'/posts'
    const form=await mediaEditor.value!.prepare()
    form.append('body',body.value.trim())
    if (target.value) {form.append('_method','PUT');form.append('version',String(target.value.version))}
    else form.append('request_id',requestId.value)
    await api.post(root+(target.value?'/'+target.value.id:''),form)
    editing.value=false
    await load(false)
  } catch(e) { formError.value=axios.isAxiosError(e)?(e.response?.status===422?'Kiểm tra nội dung/tệp đính kèm: tối đa 6 ảnh/video, video MP4/WebM/MOV dưới 100 MB.':message(e)):(e instanceof Error?e.message:message(e)) }
  finally { saving.value=false }
}
async function remove(post:Post) {
  if (saving.value || !await ask('Xóa','Ẩn bài đăng này cùng các phản hồi khỏi đại gia đình?')) return
  saving.value=true
  try { await api.delete('/families/'+family.value+'/posts/'+post.id,{data:{version:post.version}}); await load(false) }
  catch(e) { failure.value=message(e) }
  finally { saving.value=false }
}
const discussion = ref<Post>(), comments=ref<Reply[]>([]), moreComments=ref<number|null>(null), commentBusy=ref(false), commentError=ref('')
const commentBody=ref(''), commentId=ref(crypto.randomUUID()), sending=ref(false)
watch(discussion,()=>{comments.value=[];moreComments.value=null;commentBody.value='';commentId.value=crypto.randomUUID();commentError.value='';void loadReplies(false)})
async function loadReplies(more:boolean) {
  repliesRead?.abort()
  if (!discussion.value) return
  const current = repliesRead = new AbortController()
  commentBusy.value=true;commentError.value=''
  try {
    const {data}=await api.get<Page<Reply>>('/families/'+family.value+'/posts/'+discussion.value.id+'/replies',{signal:current.signal,params:{before:more?moreComments.value:undefined}})
    if (!current.signal.aborted) {comments.value=more?[...comments.value,...data.items]:data.items;moreComments.value=data.next}
  } catch(e) {if (!current.signal.aborted) commentError.value=message(e)}
  finally {if (!current.signal.aborted) commentBusy.value=false}
}
async function reply() {
  if (sending.value || !discussion.value || !commentBody.value.trim()) return
  sending.value=true;commentError.value=''
  try {
    await api.post('/families/'+family.value+'/posts/'+discussion.value.id+'/replies',{body:commentBody.value.trim(),request_id:commentId.value})
    commentBody.value='';commentId.value=crypto.randomUUID();await loadReplies(false)
  } catch(e) {commentError.value=message(e)}
  finally {sending.value=false}
}
async function removeReply(comment:Reply) {
  if (sending.value || !discussion.value || !await ask('Xóa','Xóa phản hồi này?')) return
  sending.value=true
  try {await api.delete('/families/'+family.value+'/posts/'+discussion.value.id+'/replies/'+comment.id);await loadReplies(false)}
  catch(e) {commentError.value=message(e)}
  finally {sending.value=false}
}
watch(family,()=>{editing.value=false;discussion.value=undefined;author.value=undefined;query.value=''}, {flush:'sync'})
onBeforeUnmount(()=>{read?.abort();repliesRead?.abort();clearTimeout(debounce)})
</script>
<template>
  <section class="family-posts">
    <div v-if="!groups.length" class="post-empty">Tham gia đại gia đình để chia sẻ bài viết với người thân.</div>
    <template v-else>
      <div class="posts-toolbar">
        <v-select v-model="family" :items="groups.map(g=>({title:g.name,value:g.id}))" label="Chia sẻ trong đại gia đình" hide-details density="compact" :disabled="saving||sending" />
        <v-btn color="primary" :prepend-icon="mdiPlus" @click="compose()">Viết bài</v-btn>
        <v-btn icon variant="text" :disabled="busy" aria-label="Làm mới bài đăng" @click="refresh++"><v-icon :icon="mdiRefresh" /></v-btn>
      </div>
      <div class="posts-filter">
        <v-text-field v-model="query" label="Tìm bài viết" :prepend-inner-icon="mdiMagnify" density="compact" hide-details maxlength="80" @update:model-value="search" />
        <v-btn color="primary" :variant="mine?'flat':'tonal'" @click="author=mine?undefined:account.profile?.user.id;authorName=''">Bài của tôi</v-btn>
      </div>
      <div v-if="author&&!mine" class="post-author-filter">Bài của {{ authorName }} <v-btn size="small" variant="text" @click="author=undefined">Xem tất cả</v-btn></div>
      <v-alert v-if="failure" type="warning" variant="tonal">{{ failure }}</v-alert>
      <small v-if="busy" role="status">Đang tải bài đăng…</small>
      <p v-if="!busy&&!failure&&!posts.length" class="post-empty">Chưa có bài viết phù hợp. Chia sẻ một chuyện hôm nay nhé.</p>
      <article v-for="post in posts" :key="post.id" class="post-card">
        <header>
          <span class="post-initial">{{ post.author.trim().split(/\s+/).slice(-1)[0]?.slice(0,1) }}</span>
          <span class="post-person"><button @click="author=post.author_id;authorName=post.author">{{ post.author }}</button><small>{{ stamp(post.created_at) }}</small></span>
          <v-btn v-if="post.can_edit" icon size="small" variant="text" color="primary" aria-label="Sửa bài đăng" :disabled="saving" @click="compose(post)"><v-icon :icon="mdiPencilOutline" size="18" /></v-btn>
          <v-btn v-if="post.can_edit" icon size="small" variant="text" color="error" aria-label="Xóa bài đăng" :disabled="saving" @click="remove(post)"><v-icon :icon="mdiDeleteOutline" size="18" /></v-btn>
        </header>
        <p class="post-body">{{ post.body }}</p>
        <JournalMedia v-if="post.photos?.length" :r="{title:'Bài chia sẻ',photos:post.photos}" gallery-label="Ảnh và video bài chia sẻ" media-alt="Tệp bài chia sẻ" />
        <v-btn variant="text" color="primary" :prepend-icon="mdiCommentOutline" @click="discussion=post">Xem & phản hồi</v-btn>
      </article>
      <v-btn v-if="next" variant="tonal" color="primary" :loading="busy" @click="load(true)">Xem bài trước</v-btn>
    </template>
    <VDialog v-model="editing" max-width="760" :persistent="saving" aria-label="Soạn bài đăng">
      <VCard class="post-dialog">
        <header><h3>{{ target?'Sửa bài đăng':'Chia sẻ chuyện hôm nay' }}</h3><v-btn icon variant="text" aria-label="Đóng" :disabled="saving" @click="editing=false"><v-icon :icon="mdiClose" /></v-btn></header>
        <small>Chỉ thành viên {{ groupName }} xem và phản hồi.</small>
        <VTextarea v-model="body" label="Bạn muốn chia sẻ điều gì?" rows="6" maxlength="3000" counter auto-grow :disabled="saving" />
        <PostMediaEditor v-if="editing" :key="draftKey" ref="mediaEditor" :root="'/families/'+family+'/posts'" :existing="target?.photos??[]" :part-bytes="partBytes" :disabled="saving" @ready="mediaReady=$event" @count="mediaCount=$event" />
        <v-alert v-if="formError" type="warning" variant="tonal">{{ formError }}</v-alert>
        <footer><v-btn variant="text" :disabled="saving" @click="editing=false">Hủy</v-btn><v-btn color="primary" :loading="saving" :disabled="!mediaReady||(!body.trim()&&!mediaCount)" @click="save">{{ target?'Lưu bài':'Đăng bài' }}</v-btn></footer>
      </VCard>
    </VDialog>
    <VDialog :model-value="!!discussion" max-width="760" :persistent="sending" aria-label="Phản hồi bài đăng" @update:model-value="discussion=undefined">
      <VCard v-if="discussion" class="post-dialog">
        <header><h3>{{ discussion.author }}</h3><v-btn icon variant="text" aria-label="Đóng phản hồi" :disabled="sending" @click="discussion=undefined"><v-icon :icon="mdiClose" /></v-btn></header>
        <p class="post-body">{{ discussion.body }}</p>
        <JournalMedia v-if="discussion.photos?.length" :r="{title:'Bài chia sẻ',photos:discussion.photos}" gallery-label="Ảnh và video bài chia sẻ" media-alt="Tệp bài chia sẻ" />
        <VTextarea v-model="commentBody" rows="2" auto-grow maxlength="1000" label="Viết phản hồi" :disabled="sending" />
        <v-btn color="primary" :disabled="!commentBody.trim()" :loading="sending" @click="reply">Gửi phản hồi</v-btn>
        <v-alert v-if="commentError" type="warning" variant="tonal">{{ commentError }} <v-btn variant="text" @click="loadReplies(false)">Tải lại</v-btn></v-alert>
        <small v-if="commentBusy" role="status">Đang tải phản hồi…</small>
        <div v-for="comment in comments" :key="comment.id" class="post-comment">
          <div><strong>{{ comment.author }}</strong><small>{{ stamp(comment.created_at) }}</small><p class="post-body">{{ comment.body }}</p></div>
          <v-btn v-if="comment.can_edit" icon size="small" variant="text" color="error" aria-label="Xóa phản hồi" :disabled="sending" @click="removeReply(comment)"><v-icon :icon="mdiDeleteOutline" size="18" /></v-btn>
        </div>
        <p v-if="!commentBusy&&!comments.length&&!commentError">Chưa có phản hồi.</p>
        <v-btn v-if="moreComments" variant="text" :loading="commentBusy" @click="loadReplies(true)">Phản hồi trước</v-btn>
      </VCard>
    </VDialog>
  </section>
</template>
<style scoped>
.family-posts { display:grid; gap:14px; max-width:900px; margin-inline:auto; width:100% }
.posts-toolbar { display:grid; grid-template-columns:minmax(0,1fr) auto 44px; align-items:center; gap:10px }
.posts-filter { display:grid; grid-template-columns:minmax(0,1fr) auto; align-items:center; gap:10px }
.post-card { background:var(--card); border:1px solid var(--line); border-radius:14px; padding:16px }
.post-card header,.post-dialog header,.post-dialog footer,.post-comment { display:flex; gap:8px; align-items:center }
.post-person { flex:1; min-width:0 }
.post-person button { font-weight:600; text-align:left }
.post-initial { width:38px; height:38px; border-radius:50%; background:var(--soft); color:var(--accent); display:grid; place-items:center; font-weight:600; flex:none }
.family-posts small,.post-dialog small { display:block; font-size:12px; color:var(--muted) }
.post-body { white-space:pre-wrap; overflow-wrap:anywhere; margin:12px 0; line-height:1.75; font-size:14px }
.post-card>.post-body { display:-webkit-box; -webkit-box-orient:vertical; -webkit-line-clamp:6; overflow:hidden }
.post-dialog { padding:18px; display:grid; gap:12px; overflow-y:auto }
.post-dialog :deep(.child-photo-grid),.post-card :deep(.child-photo-grid) { grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:6px; }
.post-dialog :deep(.child-media-thumb),.post-card :deep(.child-media-thumb) { grid-column:auto!important;grid-row:auto!important;aspect-ratio:4/3!important; }
.post-dialog :deep(.child-media-thumb :is(img,video)),.post-card :deep(.child-media-thumb :is(img,video)) { width:100%;height:100%;object-fit:cover; }
.post-dialog h3 { flex:1; margin:0; font-size:17px }
.post-dialog footer { justify-content:flex-end }
.post-comment { align-items:flex-start; padding:12px 0; border-top:1px solid var(--line); font-size:14px }
.post-comment>div { flex:1; min-width:0 }
.post-empty { background:var(--card); padding:24px 16px; border-radius:12px; color:var(--muted); text-align:center }
@media(max-width:599px) {
 .posts-toolbar { grid-template-columns:minmax(0,1fr) 44px }
 .posts-toolbar>.v-select { grid-column:1/-1 }
 .posts-toolbar>.v-btn:not(.v-btn--icon) { justify-self:start }
 .post-card { padding:12px }
 .post-dialog { padding:14px }
}
</style>
