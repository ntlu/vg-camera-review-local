<template>
<v-app dark>
    <v-navigation-drawer color="blue" dark v-model="drawer" :mini-variant="miniVariant" :clipped="clipped" fixed app>
        <v-list>
            <v-list-item v-for="(item, i) in renderMenu" :key="i" :to="item.to" router exact>
                <v-list-item-action>
                    <v-icon>{{ item.icon }}</v-icon>
                </v-list-item-action>
                <v-list-item-content>
                    <v-list-item-title v-text="item.title" />
                </v-list-item-content>
            </v-list-item>
            <v-list-item @click="doLogout()">
                <v-list-item-action>
                    <v-icon>
                        mdi-logout-variant
                    </v-icon>
                </v-list-item-action>
                <v-list-item-content>
                    <v-list-item-title v-text="`Logout`" />
                </v-list-item-content>
            </v-list-item>
        </v-list>
    </v-navigation-drawer>
    <v-app-bar color="blue darken-3" dark dense :clipped-left="clipped" fixed app>
        <v-app-bar-nav-icon @click.stop="drawer = !drawer" />
        <v-toolbar-title v-text="title" />
        <v-spacer />
    </v-app-bar>
    <v-main>
        <v-container fluid>
            <nuxt />
        </v-container>
    </v-main>
    <v-navigation-drawer v-model="rightDrawer" :right="right" temporary fixed>
        <v-list>
            <v-list-item @click.native="right = !right">
                <v-list-item-action>
                    <v-icon light>
                        mdi-repeat
                    </v-icon>
                </v-list-item-action>
                <v-list-item-title>Switch drawer (click me)</v-list-item-title>
            </v-list-item>
        </v-list>
    </v-navigation-drawer>
    <v-footer :absolute="!fixed" class="text-right" app>
        <small>&copy; {{ new Date().getFullYear() }} Developed by VG HR Project Team & PS team</small>
    </v-footer>
</v-app>
</template>

<script>
export default {
    data() {
        return {
            activeUser: {},
            clipped: false,
            drawer: false,
            fixed: false,
            items: [{
                icon: 'mdi-monitor-dashboard',
                title: 'Dashboard',
                to: './dashboard',
                role: ['review', 'admin']
            }, {
                icon: 'mdi-cloud-upload-outline',
                title: 'Upload photo',
                to: './upload-photo',
                role: ['review', 'admin', 'user']
            }, ],
            miniVariant: false,
            right: true,
            rightDrawer: false,
            title: 'VG PHOTO REVIEW'
        }
    },
    methods: {
        doLogout() {
            let c = confirm('Are you sure ?');
            if (c) {
                this.$session.remove('camera-auth');
                this.$router.push('./');
            }
        },
    },
    computed: {
        renderMenu() {
            let _t = this.items;
            if (this.$session.has('camera-auth')) {
                let thisRole = this.$session.get('camera-auth').app_roles.role;
                _t = _t.filter(x => x.role.includes(thisRole));
                return _t;
            }
        }
    },
    mounted() {
        if (this.$session.has('camera-auth')) {
            this.activeUser = this.$session.get('camera-auth');
        }
    }
}
</script>
