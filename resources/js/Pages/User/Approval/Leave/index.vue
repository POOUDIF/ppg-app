<template>
  <Layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ translations_leave.approval }}</h1>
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
                      :show="isLoadApproval"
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
                            <th scope="col" class="text-primary">{{ translations_leave.from }}</th>
                            <th scope="col" class="text-primary">{{ translations_leave.branch }}</th>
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
                              <inertia-link :href="route(__detail, item.id)">
                                {{ item.code }}
                              </inertia-link>
                            </td>
                            <td v-if="item.type_year && !item.status_bl">
                              {{ item.type_name + " " + item.type_year }}
                            </td>
                            <td v-else-if="item.status_bl == 1">
                                {{ translations_leave.block_leave }}
                            </td>
                            <td v-else>
                              {{ item.type_name }}
                            </td>
                            <td>
                              {{ item.firstname + " " + item.lastname }}
                            </td>
                            <td>
                              {{ item.branch_name }}
                            </td>
                            <td>
                              {{ item.created_at }}
                            </td>
                            <td>
                              <b-button-group
                                v-if="item.status_approver == 'submit'"
                              >
                                <b-button
                                  @click="actionApprove(item.id_approver)"
                                  variant="info"
                                  >{{ translations_leave.approve }}</b-button
                                >
                                <b-button
                                  @click="actionRevisi(item.id_approver)"
                                  variant="secondary"
                                  >{{ translations_leave.revision }}</b-button
                                >
                                <b-button
                                  @click="actionReject(item.id_approver)"
                                  variant="warning"
                                  >{{ translations_leave.reject }}</b-button
                                >
                              </b-button-group>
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
    <modal-form-approval
      :title="modalTitle"
      :caption="modalCaption"
      :variant="buttonClicked"
      :idItemClicked="idItemClicked"
      @handleOk="handleOk"
      @handleHidden="handleHidden"
    />
  </Layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
import Search from "@/components/Search";
import { Timeline, TimelineItem, TimelineTitle } from "vue-cute-timeline";
import throttle from "lodash/throttle";
import mapValues from "lodash/mapValues";
import ModalFormApproval from "@/components/ModalFormApproval";

export default {
  props: [
    "meta",
    "flash",
    "breadcrumbItems",
    "userinfo",
    "dataLeaves",
    "translations_leave",
    // "notif",
    "__approving",
    "__detail",
    "__index",
    "perPage",
    "filters",
    "tab",
    "counttab",
  ],
  metaInfo: { title: "Leave Approval" },
  data() {
    return {
      buttonClicked: "",
      isLoadApproval: false,
      idItemClicked: null,
      modalTitle: "",
      modalCaption: "",
      tabIndex: 0,
      sort: null,
      sortdir: null,
      form: {
        search: this.filters.search,
      },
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
    ModalFormApproval,
  },
  beforeMount() {
    this.setLsTabLeave();
  },
  mounted() {},
  methods: {
    actionApprove(id) {
      this.buttonClicked = "approve";
      this.idItemClicked = id;
      this.modalTitle = this.translations_leave.approval_form;
      this.modalCaption = this.translations_leave.approve_caption;

      this.$root.$emit("bv::show::modal", "modal-form-approval", "#btnShow");
    },
    actionRevisi(id) {
      this.buttonClicked = "revisi";
      this.idItemClicked = id;
      this.modalTitle = this.translations_leave.revision_form;
      this.modalCaption = this.translations_leave.revision_caption;

      this.$root.$emit("bv::show::modal", "modal-form-approval", "#btnShow");
    },
    actionReject(id) {
      this.buttonClicked = "reject";
      this.idItemClicked = id;
      this.modalTitle = this.translations_leave.reject_form;
      this.modalCaption = this.translations_leave.reject_caption;

      this.$root.$emit("bv::show::modal", "modal-form-approval", "#btnShow");
    },
    handleHidden() {
      this.buttonClicked = "";
      this.idItemClicked = null;
      this.modalTitle = "";
      this.modalCaption = "";
    },
    handleOk(item) {
      this.$inertia.put(route(this.__approving, item.id), item).then(() => {
        this.buttonClicked = "";
        this.idItemClicked = null;
        this.modalTitle = "";
        this.modalCaption = "";
      });
    },
    actionSortClicked(objsort) {
      this.sort = 'a.'+objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let tab = this.tab[this.tabIndex];
      let query = search ? { ...objsort, search, tab } : { ...objsort, tab };
      this.$inertia.replace(this.route(this.__index, _.omitBy(query, _.isEmpty)));
    },
    submitDelete(id) {
      // this.$inertia.delete(route(this.__destroy, id));
    },
    showMsgBoxDelete: function (id) {
      this.$bvModal
        .msgBoxConfirm(
          "Please confirm that you want to delete this reference approver.",
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okVariant: "danger",
            okTitle: "YES",
            cancelTitle: "NO",
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true,
          }
        )
        .then((value) => {
          value && this.submitDelete(id);
        })
        .catch((err) => {
          // An error occurred
        });
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    setLsTabLeave() {
      this.isLoadApproval = true;
      // this.Leave = { data: [], link: [] };
      if (this.$ls.get("tabIndexApprovalLeave")) {
        this.tabIndex = this.$ls.get("tabIndexApprovalLeave") - 1;
      }
      let query = this.form.search;
      let param = {
        search: query,
        tab: this.tab[this.tabIndex],
      };
      if (this.filters.page) {
        param.page = this.filters.page;
      }

      this.$inertia.replace(route(this.__index, param)).then(() => {
        // this.Leave = { ...this.dataLeave };
        this.isLoadApproval = false;
      });
    },
    activeTab(tabIndex) {
      this.tabIndex = tabIndex;
      this.isLoadApproval = true;
      this.$ls.set("tabIndexApprovalLeave", this.tabIndex + 1, 60 * 60 * 1000);
      let query = this.form.search;

      let param = {
        search: query,
        tab: this.tab[tabIndex],
      };
      if (this.filters.page) {
        param.page = this.filters.page;
      }
      this.$inertia.replace(route(this.__index, param)).then(() => {
        this.isLoadApproval = false;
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
