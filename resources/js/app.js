require("./bootstrap");
import "bootstrap-vue/dist/bootstrap-vue.css";
// remixicon
import "remixicon/fonts/remixicon.css";

// hover css
import "hover.css/css/hover-min.css";
import '@fortawesome/fontawesome-free/css/all.css';

import { InertiaApp } from "@inertiajs/inertia-vue";

import Vue from "vue";

// meta tools
import VueMeta from "vue-meta";

import { BootstrapVue, BootstrapVueIcons } from "bootstrap-vue";

import FlashMessage from "@smartweb/vue-flash-message";

import vSelect from "vue-select";

// untuk local storage
import Storage from "vue-ls";

// untuk moment js
const Moment = require("moment");
// require("moment/locale/id");
const MomentRange = require("moment-range");
const moment = MomentRange.extendMoment(Moment);
window.moment = moment;

Vue.use(VueMeta);

Vue.use(require("vue-moment"), {
  moment
});

// bootstrap framework
Vue.use(BootstrapVue);
Vue.use(BootstrapVueIcons);

// untuk flash message
Vue.use(FlashMessage);

// inertia app
Vue.use(InertiaApp);

// untuk localstorage
Vue.use(Storage);

// fileagent
import VueFileAgent from "vue-file-agent";
import "vue-file-agent/dist/vue-file-agent.css";

Vue.use(VueFileAgent);

// spreadsheet hotdata
import { HotTable } from "@handsontable/vue";
Vue.component("hot-table", HotTable);
import "handsontable/dist/handsontable.full.css";

// component v-select
Vue.component("v-select", vSelect);
import "vue-select/dist/vue-select.css";

//  component vueNumeric
import VueNumeric from "vue-numeric";
Vue.use(VueNumeric);

// component VueCurrencyFilter
import VueCurrencyFilter from "vue-currency-filter";
Vue.use(VueCurrencyFilter, {
  symbol: "Rp",
  thousandsSeparator: ".",
  fractionCount: 2,
  fractionSeparator: ",",
  symbolPosition: "front",
  symbolSpacing: true,
  avoidEmptyDecimals: 0
});

// native notification
import VueNativeNotification from "vue-native-notification";
Vue.use(VueNativeNotification, {
  requestOnNotify: true
});

Vue.mixin(require("./base"));

// lodash
import _ from "lodash";
Object.defineProperty(Vue.prototype, "$_", { value: _ });
// vue click outside
import vClickOutside from "v-click-outside";
Vue.use(vClickOutside);

// datepicker
import DatePicker from "vue2-datepicker";
import "vue2-datepicker/index.css";
Vue.use(DatePicker);

// MOBILE SUPPORT
// vueBottomNavigation
import VueBottomNavigation from "bottom-navigation-vue";
Vue.use(VueBottomNavigation);

// global component sort
import ThItemSort from "./components/ThItemSort";
Vue.component("ThItemSort", ThItemSort);

// fingerprintjs
// import { fpjsPlugin } from "@fingerprintjs/fingerprintjs-pro-vue-v2";
// const apiKey = "aG3tFtQIMT9SexlqnaCg";
// Vue.use(fpjsPlugin, {
//     loadOptions: {
//         apiKey,
//         region: "ap"
//     }
// });

// vue-geolocation
import VueGeolocation from "vue-browser-geolocation";
Vue.use(VueGeolocation);

//  vue-cookies
import VueCookies from "vue-cookies";
Vue.use(VueCookies, { expire: "7d" });

const app = document.getElementById("app");

const VueApp = new Vue({
  metaInfo: {
    titleTemplate: title =>
      title ? `${title} - Sinarmas Hana Finance` : "Sinarmas Hana Finance"
  },
  render: h =>
    h(InertiaApp, {
      props: {
        initialPage: JSON.parse(app.dataset.page),
        resolveComponent: name =>
          import(`./Pages/${name}`).then(module => module.default)
      }
    })
}).$mount(app);
