export const state = () => ({
    activeUserStore: {},
 })
     
 export const mutations = {
   UPDATE_USER(state, value) {
    state.activeUserStore = value;
   }
 }