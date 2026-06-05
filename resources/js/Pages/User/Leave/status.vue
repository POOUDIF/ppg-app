<template>
  <layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ translations_leave.leave_status }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <div>
          <b-card>
            <keep-alive>
              <div class="row">
                <div class="col-12">
                  <b-tabs
                    content-class="mt-3"
                    align="center"
                    v-model="tabIndex"
                    @activate-tab="activeTab"
                    small
                  >
                    <b-tab>
                      <template #title>
                        {{ translations_leave.on_process }}
                        <b-badge v-if="counttab.submit > 0" variant="primary">{{
                          counttab.submit
                        }}</b-badge>
                      </template>
                    </b-tab>
                    <b-tab>
                      <template #title>
                        {{ translations_leave.approved }}
                        <b-badge
                          v-if="counttab.approve > 0"
                          variant="primary"
                          >{{ counttab.approve }}</b-badge
                        >
                      </template>
                    </b-tab>
                    <b-tab>
                      <template #title>
                        {{ translations_leave.rejected }}
                        <b-badge v-if="counttab.reject > 0" variant="primary">{{
                          counttab.reject
                        }}</b-badge>
                      </template>
                    </b-tab>
                    <b-tab>
                      <template #title>
                        {{ translations_leave.revised }}
                        <b-badge v-if="counttab.revisi > 0" variant="primary">{{
                          counttab.revisi
                        }}</b-badge>
                      </template>
                    </b-tab>
                  </b-tabs>
                  <div class="row"></div>
                  <div class="col-lg-3 col-xs-12 mt-3">
                    <search v-model="form.search" @reset="reset" />
                  </div>
                  <div class="table-responsive">
                    <b-overlay
                      :show="isLoadLeave"
                      opacity="0.6"
                      spinner-small
                      spinner-variant="primary"
                    >
                      <table class="table mt-4">
                        <thead>
                          <tr>
                            <th scope="col">#</th>
                            <th scope="col" class="text-primary">{{ translations_leave.leave }}</th>
                            <th scope="col" class="text-primary">{{ translations_leave.leave_type }}</th>
                            <th scope="col">
                              <th-item-sort
                                :title="translations_leave.created_at"
                                itemkey="created_at"
                                :sort="sort"
                                :sortdir="sortdir"
                                @sort:clicked="actionSortClicked"
                              />
                            </th>
                            <th scope="col" class="text-primary">{{ translations_leave.action }}</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr
                            v-for="(item, index) in dataLeaves.data"
                            :key="item.id"
                          >
                            <th scope="row">
                              {{
                                (filters.page !== undefined
                                  ? filters.page - 1
                                  : 1 - 1) *
                                  perPage +
                                index +
                                1
                              }}
                            </th>
                            <td>
                              {{ item.dleave.code }}
                              <b-badge
                                v-if="item.status == 'submit'"
                                variant="info"
                                >{{ translations_leave.on_process }}</b-badge
                              >
                              <b-badge
                                v-if="item.status == 'approve'"
                                variant="success"
                                >{{ translations_leave.approved }}</b-badge
                              >
                              <b-badge
                                v-if="item.status == 'reject'"
                                variant="danger"
                                >{{ translations_leave.rejected }}</b-badge
                              >
                              <b-badge
                                v-if="item.status == 'revisi'"
                                variant="secondary"
                                >{{ translations_leave.revised }}</b-badge
                              >
                            </td>
                            <td v-if="item.dleave.status_bl">
                              {{ translations_leave.block_leave }}
                            </td>
                            <td v-else>
                              {{
                                item.dleave.ref_leave_type.name
                              }}
                            </td>
                            <td>
                              {{
                                item.created_at | moment("DD/MM/YYYY h:mm:ss a")
                              }}
                            </td>
                            <td>
                              <div class="dropdown">
                                <button
                                  class="btn btn-link"
                                  type="button"
                                  id="dropdownMenuButton"
                                  data-toggle="dropdown"
                                  aria-haspopup="true"
                                  aria-expanded="false"
                                >
                                  <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <div
                                  class="dropdown-menu"
                                  aria-labelledby="dropdownMenuButton"
                                >
                                  <inertia-link
                                    v-if="tabIndex == 3"
                                    class="dropdown-item"
                                    :href="route(__senddraft, item.id)"
                                    >{{ translations_leave.send_draft }}</inertia-link
                                  >
                                  <inertia-link
                                    :href="route(__preview, item.id)"
                                    class="dropdown-item"
                                  >
                                    {{ translations_leave.preview }}
                                  </inertia-link>
                                  <!-- <a
                                    target="_blank"
                                    class="dropdown-item"
                                    style="cursor: pointer"
                                    v-on:click="openPDF(item.id, 1200, 650)"
                                    v-if="item.status == 'approve'"
                                    >Preview PDF</a
                                  > -->
                                </div>
                              </div>
                            </td>
                          </tr>
                        </tbody>
                      </table>
                    </b-overlay>
                  </div>
                  <Pagination
                    v-if="dataLeaves.links != undefined"
                    :links="dataLeaves.links"
                  />
                </div>
              </div>
            </keep-alive>
          </b-card>
        </div>
      </div>
    </div>
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
import Search from "@/components/Search";
import throttle from "lodash/throttle";
import pickBy from "lodash/pickBy";
import mapValues from "lodash/mapValues";
import { Timeline, TimelineItem, TimelineTitle } from "vue-cute-timeline";
export default {
  props: [
    "meta",
    "flash",
    "breadcrumbItems",
    "dataLeaves",
    "userinfo",
    "currentSort",
    "currentSortDir",
    "__senddraft",
    // "notif",
    // "errors",
    "filters",
    "perPage",
    "tab",
    "counttab",
    "translations_leave",
    "__preview",
    "__index",
    // "__previewpdf",
    // "__webpreview",
  ],
  metaInfo: { title: "Leave Status" },
  data() {
    return {
      tabIndex: 0,
      sort: null,
      sortdir: null,
      form: {
        search: this.filters.search,
      },
      isLoadLeave: false,
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    Timeline,
    TimelineItem,
    TimelineTitle,
  },
  beforeMount() {
    this.setLsTabLeave();
  },
  methods: {
    actionSortClicked(objsort) {
      this.sort = objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let tab = this.tab[this.tabIndex];
      let query = search ? { ...objsort, search, tab } : { ...objsort, tab };
      this.$inertia.replace(
        this.route("leave.status.index", _.omitBy(query, _.isEmpty))
      );
    },
    reset() {
      //   this.form = mapValues(this.form, () => null);
    },
    setLsTabLeave() {
      this.isLoadLeave = true;
      // this.memo = { data: [], link: [] };
      if (this.$ls.get("tabIndexLeave")) {
        this.tabIndex = this.$ls.get("tabIndexLeave") - 1;
      }
      let query = this.form.search;
      let param = { search: query, tab: this.tab[this.tabIndex] };
      if (this.filters.page) {
        param.page = this.filters.page;
      }
      this.$inertia.replace(route(this.__index, param)).then(() => {
        this.isLoadLeave = false;
      });
    },
    activeTab(tabIndex) {
      this.tabIndex = tabIndex;
      this.isLoadLeave = true;
      this.$ls.set("tabIndexLeave", this.tabIndex + 1, 60 * 60 * 1000);
      let param = { tab: this.tab[tabIndex] };
      if (this.filters.page) {
        param.page = this.filters.page;
      }
      this.$inertia.replace(route(this.__index, param)).then(() => {
        this.isLoadLeave = false;
      });
    },
  },
  watch: {
    form: {
      handler: throttle(function () {
        let query = this.form.search;
        this.$inertia.replace(
          this.route(
            this.__index,
            Object.keys(query).length
              ? { search: query, tab: this.tab[this.tabIndex] }
              : {
                  remember: "forget",
                  tab: this.tab[this.tabIndex],
                }
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>
