<template>
<v-container>
    <auth></auth>
    <v-card outlined class="mx-auto">
        <v-card-title class="text-uppercase font-weight-light">
            <v-icon>mdi-plus</v-icon>
            Blank
        </v-card-title>
        <v-divider></v-divider>
        <v-container>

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
            api: 'http://gmo021.cansportsvg.com/api/sma-api/',
            snackBar: false,
            snackBarText: null,
        }
    },
    methods: {
        
        showSnackBar(msg, timeout) {
            this.snackBar = true;
            this.snackBarText = msg;
            setTimeout(() => {
                this.snackBar = false;
                this.snackBarText = null;
            }, timeout);
        },
    },
    computed: {
       
    }
}
</script>
