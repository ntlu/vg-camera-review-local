<template>
<v-container>
    <auth></auth>
    <v-card outlined class="mx-auto">
        <v-card-title class="text-uppercase font-weight-light d-flex justify-space-between">

            <div>
                <v-btn-toggle dense v-model="filterToggle">
                    <v-btn small class="text-capitalize">
                        Approve
                    </v-btn>
                    <v-btn small class="text-capitalize">
                        Review
                    </v-btn>
                    <v-btn small class="text-capitalize" :class="(waitingBadgeComp)?'pl-5':''">
                        Waiting <span class="error--text">({{ waitingBadgeComp }})</span>
                    </v-btn>
                    <v-btn small class="text-capitalize">
                        Decline
                    </v-btn>
                    <v-btn small class="text-capitalize">
                        All
                    </v-btn>
                </v-btn-toggle>
            </div>
        </v-card-title>
        <v-divider></v-divider>
        <v-container>
            <v-row>
                <v-col lg="12">
                    <v-data-table :headers="headers" :items="renderData">
                        <template v-slot:item.username="{ item }">
                            <span class="text-uppercase">{{ item.empno }} - {{ item.name }}</span>
                        </template>
                        <template v-slot:item.status="{ item }">
                            <v-chip class="text-capitalize" x-small :color="(item.status === 'waiting')?'orange':(item.status === 'review')?'primary':(item.status === 'decline')?'error':'success'" dark>
                                {{item.status}}
                            </v-chip>
                        </template>
                        <template v-slot:item.dept_logs="{ item }">
                            <small v-if="item.jDeptLogs" class="text-capitalize">{{ item.jDeptLogs.who }} <br>{{ item.jDeptLogs.when }}
                            <span class="red--text" v-if="item.jDeptLogs.reason">
                            <br>
                            {{item.jDeptLogs.reason}}
                            </span>
                            </small>
                        </template>
                        <template v-slot:item.ps_logs="{ item }">
                            <small v-if="item.jPsLogs" class="text-capitalize">{{ item.jPsLogs.who }} <br> {{ item.jPsLogs.when }}
                            <span class="red--text" v-if="item.jPsLogs.reason">
                            <br>
                            {{item.jPsLogs.reason}}
                            </span>
                            </small>
                        </template>
                        <template v-slot:item.pid="{ item }">
                            <v-btn :disabled="(item.dept === activeUser.dept)?false:true" small color="primary" :to="`review?pid=${item.pid}`">Review</v-btn>
                            <v-btn dark v-show="activeUser.app_roles.role === 'admin' && (item.status === 'review' || item.status === 'approve')" small color="success" :to="`review-admin?pid=${item.pid}`">{{ (item.status === 'approve')?'Re-approve':'Approve' }}</v-btn>
                        </template>
                    </v-data-table>
                </v-col>
            </v-row>
            <v-snackbar v-model="snackBar" right bottom color="deep-purple accent-4" elevation="24">
                {{ snackBarText }}
            </v-snackbar>
        </v-container>
    </v-card>
</v-container>
</template>

<script>
import auth from '~/components/auth';
export default {
    component: ['auth'],
    data() {
        return {
            api: 'http://gmo021.cansportsvg.com/api/camera-api/',
            snackBar: false,
            snackBarText: null,
            filterToggle: 0,
            activeUser: null,
            headers: [{
                    text: 'Taken by',
                    value: 'username'
                },
                {
                    text: 'From dept',
                    value: 'dept',
                    align: 'center',
                },
                {
                    text: 'Submited at',
                    value: 'created_at',
                    align: 'center'
                }, {
                    text: 'Status',
                    value: 'status',
                    align: 'center'
                }, , {
                    text: 'Dept approval',
                    value: 'dept_logs',
                    align: 'center'
                }, {
                    text: 'PS approval',
                    value: 'ps_logs',
                    align: 'center'
                }, {
                    text: 'Action',
                    value: 'pid'
                }
            ],
            items: []
        }
    },
    methods: {
        async getData() {
            await this.$axios.post(this.api + 'photoDashboardData', {
                role: this.activeUser.app_roles.role,
                dept: this.activeUser.dept
            }).then(res => {
                if (res.status === 200) {
                    this.items = res.data;
                    this.snackBar = false;
                    this.setFilterByRole();
                }
            }).catch(err => {
                console.log(err);
            })
        },
        showSnackBar(msg, timeout) {
            let t = (timeout) ? timeout : 3000;
            this.snackBar = true;
            this.snackBarText = msg;
            setTimeout(() => {
                this.snackBar = false;
                this.snackBarText = null;
            }, t);
        },
        setFilterByRole() {
            // role.admin -> review | role.review -> waiting
            if (this.appRoleComp === 'admin') {
                this.filterToggle = 1;
            } else {
                this.filterToggle = 2;
            }
        },
        async declineById(){

        }
    },
    computed: {
        renderData() {
            if (this.items) {
                let r = this.items;
                let stat = ['approve', 'review', 'waiting', 'decline', 'all'];
                r.filter(x => {
                    x.jDeptLogs = JSON.parse(x.dept_logs);
                    x.jPsLogs = JSON.parse(x.ps_logs);
                });

                if (this.filterToggle !== 4) { //ALL
                    r = r.filter(x => x.status === stat[this.filterToggle]);
                }

                return r;
            } else {
                return [];
            }
        },
        appRoleComp() {
            if (this.activeUser) {
                return this.activeUser.app_roles.find(x => x.app === 'camera').role;
            } else {
                return null;
            }
        },
        waitingBadgeComp() {
            if (this.items.length) {
                return this.items.filter(x => x.status === 'waiting').length;
            }
        }
    },
    mounted() {
        if (this.$session.get('camera-auth')) {
            this.activeUser = this.$session.get('camera-auth');
            this.getData();
            this.showSnackBar('Please wait for data loading....', 20000);
        } else {
            console.log('failed');
        }
    }
}
</script>
