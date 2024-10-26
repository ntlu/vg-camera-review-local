import Vue from 'vue'
import dayjs from 'dayjs'
import VueSession from 'vue-session'
let options = { persist: true }
Vue.use(VueSession,options)
Vue.use(dayjs)