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
                      v-b-modal.modal-form-working-hour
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
                <table class="table mt-4">
                  <thead>
                    <tr>
                      <th scope="col">#</th>
                      <th scope="col">
                        <th-item-sort
                          :title="translations_ref.name"
                          itemkey="name"
                          :sort="sort"
                          :sortdir="sortdir"
                          @sort:clicked="actionSortClicked"
                        />
                      </th>
                      <th scope="col" class="text-primary">{{ translations_ref.type }}</th>
                      <th scope="col" class="text-primary">{{ translations_ref.for }}</th>
                      <th scope="col">
                        <th-item-sort
                          :title="translations_ref.desc_days"
                          itemkey="working_days"
                          :sort="sort"
                          :sortdir="sortdir"
                          @sort:clicked="actionSortClicked"
                        />
                      </th>
                      <th scope="col">
                        <th-item-sort
                          :title="translations_ref.time_in"
                          itemkey="time_in"
                          :sort="sort"
                          :sortdir="sortdir"
                          @sort:clicked="actionSortClicked"
                        />
                      </th>
                      <th scope="col">
                        <th-item-sort
                          :title="translations_ref.time_out"
                          itemkey="time_out"
                          :sort="sort"
                          :sortdir="sortdir"
                          @sort:clicked="actionSortClicked"
                        />
                      </th>
                      <!-- <th scope="col">
                        <th-item-sort
                          title="Holiday Rule"
                          itemkey="holiday_rule"
                          :sort="sort"
                          :sortdir="sortdir"
                          @sort:clicked="actionSortClicked"
                        />
                      </th> -->
                      <th scope="col">
                        <th-item-sort
                          title="Status"
                          itemkey="active"
                          :sort="sort"
                          :sortdir="sortdir"
                          @sort:clicked="actionSortClicked"
                        />
                      </th>
                      <th scope="col" class="text-primary">{{ translations_ref.action }}</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(item, index) in dataWorkingHours.data"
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
                        {{ item.name }}
                      </td>
                      <td>
                        <strong class="text-info">
                          {{ item.wh_opt.name }}
                        </strong>
                      </td>
                      <td>
                        <b-badge
                          v-for="(selected_for_label,
                          index) in item.selected_for_label"
                          :key="index"
                          variant="secondary"
                          class="mr-2"
                          >{{ selected_for_label.name }}</b-badge
                        >
                      </td>
                      <td>
                        {{ item.describe_days }}
                      </td>
                      <td>
                        {{ item.time_in | moment("HH:mm") }}
                      </td>
                      <td>
                        {{ item.time_out | moment("HH:mm") }}
                      </td>
                      <!-- <td>
                        <span
                          v-if="item.holiday_rule"
                          class="badge badge-primary"
                          >Yes</span
                        >
                        <span v-else class="badge badge-secondary">No</span>
                      </td> -->
                      <td>
                        <span v-if="item.active" class="badge badge-success"
                          >{{ translations_ref.active }}</span
                        >
                        <span v-else class="badge badge-secondary"
                          >{{ translations_ref.inactive }}</span
                        >
                      </td>
                      <td>
                        <div class="dropdown">
                          <b-button-group size="sm">
                            <b-button
                              v-b-modal.modal-form-working-hour
                              variant="primary"
                              @click="itemClicked = index"
                              ><i class="fa fa-edit" aria-hidden="true"></i
                            ></b-button>
                            <b-button
                              href="#"
                              variant="danger"
                              @click="showMsgBoxDelete(item.id)"
                              ><i class="fa fa-trash-alt" aria-hidden="true"></i
                            ></b-button>
                          </b-button-group>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
                <Pagination :links="dataWorkingHours.links" />
              </div>
            </div>
          </keep-alive>
        </b-card>
      </div>
    </div>
    <modal-form-working-hour :indexWorkingHour="itemClicked" :errors="errors" />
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
import ModalFormWorkingHour from "@/components/ModalFormWorkingHour.vue";
import FilterYear from "@/components/FilterYear.vue";

export default {
  props: [
    "dataWorkingHours",
    "currentSort",
    "currentSortDir",
    "flash",
    "breadcrumbItems",
    "userinfo",
    "translations_ref",
    "filters",
    "perPage",
    "can",
    "errors"
  ],
  metaInfo: { title: "Reference Working Hours" },
  data() {
    return {
      form: {
        search: this.filters.search
      },
      sort: null,
      sortdir: null,
      itemClicked: null,
      isCheched: false,
      submitState: false,
      title: this.translations_ref.ref_wh
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    ModalFormWorkingHour,
    FilterYear
  },
  mounted() {
    this.sort = this.currentSort;
    this.sortdir = this.currentSortDir;
  },
  methods: {
    submitDelete(id) {
      this.$inertia.delete(route("attendance.refWorkingHour.destroy", id));
    },
    submitDeleteAll(idx) {
      //   this.$inertia.delete(route("post.news.delete-all", idx.join()));
    },
    showMsgBoxDelete: function(id) {
      this.$bvModal
        .msgBoxConfirm(this.translations_ref.msg_delete_wh, {
          title: "Please Confirm",
          size: "sm",
          buttonSize: "sm",
          okVariant: "danger",
          okTitle: "YES",
          cancelTitle: "NO",
          footerClass: "p-2",
          hideHeaderClose: false,
          centered: true
        })
        .then(value => {
          value && this.submitDelete(id);
        })
        .catch(err => {
          // An error occurred
        });
    },
    showMsgBoxDeleteAll: function() {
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
            centered: true
          }
        )
        .then(value => {
          // value && this.submitDeleteAll(this.selected);
        })
        .catch(err => {
          // An error occurred
        });
    },
    uncheckAll: function() {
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
          "attendance.refWorkingHour.index",
          _.omitBy(query, _.isEmpty)
        )
      );
    }
  },
  watch: {
    form: {
      handler: throttle(function() {
        let query = this.form.search;

        this.$inertia.replace(
          this.route(
            "attendance.refWorkingHour.index",
            query ? { search: query } : { remember: "forget" }
          )
        );
      }, 150),
      deep: true
    }
  }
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
