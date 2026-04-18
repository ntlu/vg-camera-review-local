import colors from 'vuetify/es5/util/colors'

export default {
  publicRuntimeConfig: {
    isDev: process.env.NODE_ENV !== 'production',
    globalUserApi: "/api/global-user/",
    storageUrl: "/api/storage/app/",
  },
  axios: {
    baseURL: '/',
    browserBaseURL: '/',
    proxy: true
  },
  proxy: {
    '/api/': {
      target: 'http://gmo021.cansportsvg.com/api/',
      pathRewrite: { '^/api/': '/' },
      changeOrigin: true
    }
  },
  // Disable server-side rendering: https://go.nuxtjs.dev/ssr-mode
  ssr: false,
  server: {
    port: 3045, // default: 3000
    host: '0.0.0.0' // default: localhost
  },
  // Target: https://go.nuxtjs.dev/config-target
  target: 'static',
  router: {
    base: '/camera/admin',
  },
  generate: {
    dir: 'dist',
  },

  // Global page headers: https://go.nuxtjs.dev/config-head
  head: {
    titleTemplate: '%s - VG photo review',
    title: 'VG photo review',
    htmlAttrs: {
      lang: 'en'
    },
    meta: [
      { charset: 'utf-8' },
      { name: 'viewport', content: 'width=device-width, initial-scale=1' },
      { hid: 'description', name: 'description', content: '' }
    ],
    link: [
      { rel: 'icon', type: 'image/x-icon', href: '/favicon.ico' }
    ]
  },

  // Global CSS: https://go.nuxtjs.dev/config-css
  css: [
    '~/static/webfont.css'
  ],

  // Plugins to run before rendering page: https://go.nuxtjs.dev/config-plugins
  plugins: [
    { src: '~/plugins/vue-plugins', mode: 'client' },
  ],

  // Auto import components: https://go.nuxtjs.dev/config-components
  components: true,

  // Modules for dev and build (recommended): https://go.nuxtjs.dev/config-modules
  buildModules: [
    // https://go.nuxtjs.dev/vuetify
    '@nuxtjs/vuetify',
    'nuxtjs-mdi-font'
  ],

  // Modules: https://go.nuxtjs.dev/config-modules
  modules: ["@nuxtjs/axios", "@nuxtjs/proxy", "nuxt-i18n"],
  i18n: {
    defaultLocale: "en",
    vueI18nLoader: true,
  },

  // Vuetify module configuration: https://go.nuxtjs.dev/config-vuetify
  vuetify: {
    defaultAssets: {
      font: false,
      icons: false,
    },
    customVariables: ['~/assets/variables.scss'],
    theme: {
      dark: false,
      themes: {
        dark: {
          primary: colors.blue.darken2,
          accent: colors.grey.darken3,
          secondary: colors.amber.darken3,
          info: colors.teal.lighten1,
          warning: colors.amber.base,
          error: colors.deepOrange.accent4,
          success: colors.green.accent3
        }
      }
    }
  },

  // Build Configuration: https://go.nuxtjs.dev/config-build
  build: {
    watchers: {
      webpack: {
        ignored: /node_modules/
      }
    }
  }
}
