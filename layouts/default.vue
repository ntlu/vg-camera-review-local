<template>
 <div>   
    <v-app v-if="loaded" dark>
        <v-navigation-drawer
          style="z-index: 1000;"
          color="#ff9800e0"
          dark
          v-model="drawer"
          :mini-variant="miniVariant"
          temporary
          :clipped="clipped"
          fixed
          app
        >
            <v-list>
                <v-list-item
                  v-for="(item, i) in renderMenu"
                  :key="i"
                  :to="item.to || undefined"
                  :href="item.href || undefined"
                  :router="!!item.to"
                  exact
                  link
                  target="_self"
                >
                    <v-list-item-action>
                        <v-icon>{{ item.icon }}</v-icon>
                    </v-list-item-action>
                    <v-list-item-content>
                        <v-list-item-title>
                          {{ typeof item.title === 'string' ? $t(item.title) : item.title }}
                        </v-list-item-title>
                    </v-list-item-content>
                </v-list-item>
            </v-list>
        </v-navigation-drawer>

        <v-app-bar color="orange" dark dense :clipped-left="clipped" fixed app>
            <v-app-bar-nav-icon @click.stop="drawer = !drawer" />
            <v-toolbar-title v-if="$vuetify.breakpoint.mdAndUp" style="color: white; font-weight: 500">
                {{ $t('appname') }} 
                <v-chip class="ml-3" small color="white" text-color="black">V.1.2.0</v-chip>
            </v-toolbar-title>
            
            <div v-if="$vuetify.breakpoint.xsOnly">
                <v-select
                  :items="itemsLocale" 
                  v-model="selectedLocale"
                  @change="locale(selectedLocale)"
                  hide-details
                  outlined
                  dense
                  style="font-size: 12px; max-width: 110px; z-index: 10000;"
                  prepend-inner-icon="mdi-earth"
                />
            </div>

            <v-spacer />
            
            <div v-if="$vuetify.breakpoint.smAndUp">
                <v-btn @click="locale('vi')" text>VI</v-btn>
                <v-btn @click="locale('en')" text>EN</v-btn>
                <v-btn @click="locale('cn')" text class="mr-10">中文</v-btn>
            </div>
            
            <!-- <label v-if="$session.has('camera')">
                {{ $t("hi") }}: {{ $session.get("camera").name }} -
                {{ $session.get("camera").dept }}
            </label> -->
                        
            <label v-if="activeUser && activeUser.name">
                {{ $t("hi") }}: {{ activeUser.name }} -
                {{ activeUser.dept }}
            </label>
        </v-app-bar>

        <v-main>
            <v-container fluid>
                <nuxt :activeUser="activeUser" />
            </v-container>
        </v-main>

        <v-navigation-drawer v-model="rightDrawer" :right="right" temporary fixed>
            <v-list>
                <v-list-item @click.native="right = !right">
                    <v-list-item-action>
                        <v-icon light>mdi-repeat</v-icon>
                    </v-list-item-action>
                    <v-list-item-title>Switch drawer (click me)</v-list-item-title>
                </v-list-item>
            </v-list>
        </v-navigation-drawer>

        <!-- <v-footer :absolute="!fixed" class="text-right" app>
            <small>&copy; {{ new Date().getFullYear() }} Developed by VG - PS team</small>
        </v-footer> -->
    </v-app>
    <AuthComp 
        v-if="!activeUser || !activeUser.empno" 
        ref="authComp" 
        app="camera" 
        :api-url="'/api'"
        @setUser="setUser" 
    />
 </div>
</template>

<script>
import AuthComp from "../../../@global-component/auth-comp";
export default {
  components: { AuthComp },
  data() {
    return {
      loaded: false,
      selectedLocale: "en",
      itemsLocale: [
        { text: "EN", value: "en" },
        { text: "VI", value: "vi" },
        { text: "中文", value: "cn" }
      ],
      activeUser_data: null, // Dùng để trigger reactivity nếu cần
      clipped: false,
      drawer: false,
      fixed: false,
      items: [
        // ✅ Dashboard: route nội bộ
        {
          icon: 'mdi-monitor-dashboard',
          title: 'dash',     // i18n key
          to: './',
          role: ['user','review','admin']
        },
        // ✅ Go Home: link ngoài
        {
          icon: 'mdi-home',
          title: 'go_home',  // i18n key
          href: '/',
          role: ['user','review','admin']
        }
      ],
      miniVariant: false,
      right: true,
      rightDrawer: false,
      title: this.$t("appname"),
    }
  },
  methods: {
    setUser(user) {
      const getPriRole = (userData) => {
          if (!userData) return null;
          // Nếu đã chuẩn rồi
          if (userData.app_roles && (userData.app_roles.app === 'camera' || userData.app_roles.app === 'aw-camera') && userData.app_roles.role) {
              return userData.app_roles;
          }

          let roles = [];
          try {
              if (typeof userData.app_roles === 'string') {
                  roles = JSON.parse(userData.app_roles);
              } else if (Array.isArray(userData.app_roles)) {
                  roles = userData.app_roles;
              } else if (userData.app_roles && userData.app_roles.role) {
                  roles = [userData.app_roles];
              }

              if (userData.limit_role) {
                  const limit = typeof userData.limit_role === 'string' ? JSON.parse(userData.limit_role) : userData.limit_role;
                  if (Array.isArray(limit)) roles = roles.concat(limit);
              }

              if (userData.role && !roles.some(x => (x.app === 'camera' || x.app === 'aw-camera'))) {
                  roles.push({ app: 'camera', role: userData.role });
              }
          } catch (e) { console.error("Error parsing roles in layout", e); }

          if (!Array.isArray(roles)) roles = [];
          
          return roles.find(x => (x.app === 'camera' || x.app === 'aw-camera') && x.role === 'admin') ||
                 roles.find(x => (x.app === 'camera' || x.app === 'aw-camera') && x.role === 'review') ||
                 roles.find(x => (x.app === 'camera' || x.app === 'aw-camera')) || null;
      };

      const cameraRole = getPriRole(user);

      if (!cameraRole) {
        alert(this.$t('No access to camera system'));
        return;
      }
      
      // Create a lean session object to avoid 4KB storage limits
      const sessionData = { 
          username: user.username,
          dept: user.dept,
          high_dept: user.high_dept,
          empno: user.empno,
          name: user.name,
          app_roles: cameraRole 
      };
      
      console.log("Setting user session for camera system. Role:", cameraRole.role);

      // Kiểm tra nếu user hiện tại đã giống hệt user vừa nhận thì không làm gì tiếp (tránh loop)
      const isUnchanged = this.activeUser_data && 
                         this.activeUser_data.empno === sessionData.empno && 
                         this.activeUser_data.app_roles?.role === sessionData.app_roles?.role;

      if (isUnchanged && this.loaded) {
          console.log("User data unchanged, skipping update.");
          return;
      }

      this.$session.set('camera', sessionData);
      this.activeUser_data = sessionData; // Cập nhật local state
      this.loaded = true;
      
      // Emit event toàn cục cho các page nhận
      console.log("Emitting setUser event with role:", sessionData.app_roles.role);
      this.$nuxt.$emit('setUser', sessionData);
      
      this.$router.push('./');
    },
    locale(tg) {
      this.$i18n.setLocale(tg);
      $nuxt.$emit("change-locale", tg);
      this.$vuetify.lang.current = tg;
    },
  },
  computed: {
    renderMenu() {
      // Nếu chưa có session → vẫn cho hiển thị Go Home
      if (!this.activeUser || !this.activeUser.empno) {
        return this.items.filter(x => x.title === 'go_home');
      }
      const role = this.activeUser.app_roles?.role;
      if (!role) return this.items; // fallback: hiện tất cả
      return this.items.filter(x => x.role.includes(role));
    },
    activeUser() {
      try {
        return this.activeUser_data || this.$session.get('camera') || {};
      } catch (e) {
        console.error("Corrupted session detected in activeUser, clearing...", e);
        if (process.client) {
            localStorage.removeItem('vue-session-key');
        }
        return {};
      }
    }
  },
  mounted() {
    try {
        if (this.$session.has('camera')) {
          this.activeUser_data = this.$session.get('camera');
          // Emit event so that pages can receive it on refresh/mount
          this.$nuxt.$emit('setUser', this.activeUser_data);
        }
    } catch (e) {
        console.error("Corrupted session detected on mount, clearing...", e);
        if (process.client) {
            localStorage.removeItem('vue-session-key');
        }
    }
    // đảm bảo hiển thị giao diện ngay lần đầu
    this.loaded = true;
  },
}
</script>

<style scoped>
</style>

<i18n>
{
  "en": {
    "dash": "Dashboard",
    "logout" : "Logout",
    "appname" : "VG - PHOTO REVIEW",
    "confirm_logout":"Want to logout ?",
    "hi":"Hi",
    "go_home": "Go Home"
  },
  "cn": {
    "dash": "主控板",
    "logout" : "登出",
    "appname" : "VG - 照片審核",
    "confirm_logout":"確定登出？",
    "hi":"你好",
    "go_home": "回到门户"
  },
  "vi": {
    "dash": "Bảng điều khiển",
    "logout" : "Đăng xuất",
    "appname" : "VG - Phê duyệt ảnh",
    "confirm_logout":"Bạn muốn đăng xuất?",
    "hi":"Xin chào",
    "go_home": "Về trang chủ"
  }
}
</i18n>
