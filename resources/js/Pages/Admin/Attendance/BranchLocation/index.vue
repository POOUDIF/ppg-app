<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ title }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card>
          <keep-alive>
            <div class="row">
              <div class="col-12">
                <div class="row">
                  <div class="col-12">
                    <b-button
                      size="sm"
                      class="float-right"
                      v-b-modal.modal-form-branch-location
                      variant="primary"
                      @click="itemClicked = null"
                    >
                      <i class="fa fa-plus"></i>
                    </b-button>
                  </div>
                </div>
                <div class="col-lg-3 col-xs-12 mt-3">
                  <search v-model="form.search" @reset="reset" />
                </div>
                <!-- table news -->
                <div class="table-responsive">
                  <table class="table mt-4">
                    <thead>
                      <tr>
                        <th scope="col">#</th>
                        <th scope="col">
                          <th-item-sort
                            title="Branch"
                            itemkey="id_branch"
                            :sort="sort"
                            :sortdir="sortdir"
                            @sort:clicked="actionSortClicked"
                          />
                        </th>
                        <th scope="col">
                          <th-item-sort
                            title="IP"
                            itemkey="ip"
                            :sort="sort"
                            :sortdir="sortdir"
                            @sort:clicked="actionSortClicked"
                          />
                        </th>
                        <th scope="col">
                          <th-item-sort
                            title="IPv6"
                            itemkey="ipv6"
                            :sort="sort"
                            :sortdir="sortdir"
                            @sort:clicked="actionSortClicked"
                          />
                        </th>
                        <th scope="col">
                          <th-item-sort
                            title="Latitude"
                            itemkey="lat"
                            :sort="sort"
                            :sortdir="sortdir"
                            @sort:clicked="actionSortClicked"
                          />
                        </th>
                        <th scope="col">
                          <th-item-sort
                            title="Longitude"
                            itemkey="lng"
                            :sort="sort"
                            :sortdir="sortdir"
                            @sort:clicked="actionSortClicked"
                          />
                        </th>
                        <th scope="col">
                          <th-item-sort
                            title="Status"
                            itemkey="is_active"
                            :sort="sort"
                            :sortdir="sortdir"
                            @sort:clicked="actionSortClicked"
                          />
                        </th>
                        <th scope="col" class="text-primary">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="(item, index) in dataBranchLocation.data"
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
                          {{ item.branch.branch_name }}
                        </td>
                        <td>
                          {{ item.ip }}
                        </td>
                        <td>
                          {{ item.ipv6 }}
                        </td>
                        <td>
                          {{ item.lat }}
                        </td>
                        <td>
                          {{ item.lng }}
                        </td>
                        <td>
                          <span
                            v-if="item.is_active"
                            class="badge badge-primary"
                            >active</span
                          >
                        </td>
                        <td>
                          <div class="dropdown">
                            <b-button-group size="sm">
                              <b-button
                                v-b-modal.modal-form-branch-location
                                variant="primary"
                                @click="itemClicked = index"
                                ><i class="fa fa-edit" aria-hidden="true"></i
                              ></b-button>
                              <b-button
                                href="#"
                                variant="danger"
                                @click="showMsgBoxDelete(item.id)"
                                ><i
                                  class="fa fa-trash-alt"
                                  aria-hidden="true"
                                ></i
                              ></b-button>
                            </b-button-group>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <Pagination :links="dataBranchLocation.links" />
              </div>
            </div>
          </keep-alive>
        </b-card>
      </div>
    </div>
    <modal-form-branch-location
      :indexBranchLocation="itemClicked"
      :errors="errors"
    />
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
import ModalFormBranchLocation from "@/components/ModalFormBranchLocation.vue";
import FilterYear from "@/components/FilterYear.vue";

export default {
  props: [
    "dataBranchLocation",
    "currentSort",
    "currentSortDir",
    "flash",
    "breadcrumbItems",
    "userinfo",
    "title",
    "filters",
    "perPage",
    "can",
    "errors",
  ],
  data() {
    return {
      form: {
        search: this.filters.search,
        selectedYear: this.filters.selectedYear,
      },
      sort: null,
      sortdir: null,
      itemClicked: null,
      isCheched: false,
      submitState: false,
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    ModalFormBranchLocation,
    FilterYear,
  },
  mounted() {
    this.sort = this.currentSort;
    this.sortdir = this.currentSortDir;
  },
  methods: {
    changeSelected(year) {
      this.form.selectedYear = year;
    },
    submitDelete(id) {
      this.$inertia.delete(route("attendance.refBranchLocation.destroy", id));
    },
    submitDeleteAll(idx) {
      //   this.$inertia.delete(route("post.news.delete-all", idx.join()));
    },
    showMsgBoxDelete: function (id) {
      this.$bvModal
        .msgBoxConfirm(
          "Please confirm that you want to delete this location.",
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
    showMsgBoxDeleteAll: function () {
      this.$bvModal
        .msgBoxConfirm(
          "Please confirm that you want to delete this checked post.",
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
          // value && this.submitDeleteAll(this.selected);
        })
        .catch((err) => {
          // An error occurred
        });
    },
    uncheckAll: function () {
      // this.selected = []
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    actionSortClicked(objsort) {
      this.sort = objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let query = search ? { ...objsort, search } : { ...objsort };
      this.$inertia.replace(
        this.route(
          "attendance.refBranchLocation.index",
          _.omitBy(query, _.isEmpty)
        )
      );
    },
  },
  watch: {
    form: {
      handler: throttle(function () {
        let query = this.form.search;
        let year = this.form.selectedYear;

        this.$inertia.replace(
          this.route(
            "attendance.refBranchLocation.index",
            query
              ? { search: query, selectedYear: year }
              : { selectedYear: year, remember: "forget" }
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>
<style scoped>
.btn-file {
  position: relative;
  overflow: hidden;
}
.btn-file input[type="file"] {
  position: absolute;
  top: 0;
  right: 0;
  min-width: 100%;
  min-height: 100%;
  font-size: 100px;
  text-align: right;
  filter: alpha(opacity=0);
  opacity: 0;
  outline: none;
  cursor: inherit;
  display: block;
}
</style>
