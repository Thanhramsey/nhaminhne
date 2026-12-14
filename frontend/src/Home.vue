<script setup lang="ts">
import {mdiHomeHeart} from '@mdi/js'
import {useHealth} from './health'
const health=useHealth()
health.check()
</script>
<template>
<v-app><main>
<header><div class="mark"><v-icon :icon="mdiHomeHeart" size="34"/></div><div><h1>Nhà Mình Nè!</h1><p>Chuyện nhà mình, quản lý cùng nhau.</p></div></header>
<section><h2>{{ health.status }}</h2><p>Không gian dành riêng cho gia đình bạn.</p>
<v-btn color="primary" class="mt-4" rounded="xl" @click="health.check">Kiểm tra kết nối</v-btn></section>
</main></v-app>
</template>
