<script setup>
import { onBeforeUnmount, onMounted } from 'vue'
import { RouterView, useRoute, useRouter } from 'vue-router'
import AppHeader from '@/components/AppHeader.vue'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

function onUnauthorized() {
  auth.clear()

  if (route.meta.roles) {
    router.push({ name: 'login', query: { redirect: route.fullPath, expired: '1' } })
  }
}

onMounted(() => window.addEventListener('antriku:unauthorized', onUnauthorized))
onBeforeUnmount(() => window.removeEventListener('antriku:unauthorized', onUnauthorized))
</script>

<template>
  <AppHeader v-if="!route.meta.bare" />
  <RouterView />
</template>