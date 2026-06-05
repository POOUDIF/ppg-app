<template>
  <layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Reference Submission Type</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <div>
          <b-card>
            <keep-alive>
              <div class="row">
                <div class="col-12">
                  <div class="row">
                    <div class="col-12">
                      <b-button
                        size="sm"
                        class="float-right"
                        v-b-modal.modal-form-submission-type
                        variant="primary"
                        @click="itemClicked = null"
                        ><i class="fa fa-plus"></i
                      ></b-button>
                    </div>
                  </div>
                  <div class="col-lg-3 col-xs-12 mt-3">
                    <search v-model="form.search" @reset="reset" />
                  </div>
                  <div class="table-responsive">
                    <table class="table mt-4">
                      <thead>
                        <tr>
                          <th scope="col">#</th>
                          <th scope="col">
                            <th-item-sort
                              title="Name"
                              itemkey="name"
                              :sort="sort"
                              :sortdir="sortdir"
                              @sort:clicked="actionSortClicked"
                            />
                          </th>
                          <th scope="col">
                            <th-item-sort
                              title="Alias"
                              itemkey="alias"
                              :sort="sort"
                              :sortdir="sortdir"
                              @sort:clicked="actionSortClicked"
                            />
                          </th>
                          <th scope="col">Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr
                          v-for="(item, index) in dataRefSubType.data"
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
                            {{ item.alias }}
                          </td>
                          <td>
                            <b-button-group size="sm">
                              <b-button
                                v-b-modal.modal-form-submission-type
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
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  <Pagination :links="dataRefSubType.links" />
                </div>
              </div>
            </keep-alive>
          </b-card>
        </div>
      </div>
    </div>
    <modal-form-submission-type
      :indexRefSubType="itemClicked"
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
import ModalFormSubmissionType from "@/components/ModalFormSubmissionType.vue";

export default {
  props: [
    "meta",
    "flash",
    "breadcrumbItems",
    "dataRefSubType",
    "currentSort",
    "currentSortDir",
    "userinfo",
    "filters",
    "perPage",
    "errors",
  ],
  metaInfo: { title: "Reference Submission Type" },
  data() {
    return {
      itemClicked: null,
      form: {
        search: this.filters.search,
      },
      sort: null,
      sortdir: null,
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    ModalFormSubmissionType,
  },
  mounted() {
    this.sort = this.currentSort;
    this.sortdir = this.currentSortDir;
  },
  methods: {
    submitDelete(id) {
      this.$inertia.delete(route("attendance.submission-type.destroy", id));
    },
    showMsgBoxDelete: function (id) {
      this.$bvModal
        .msgBoxConfirm(
          "Please confirm that you want to delete this leave type.",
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
    actionSortClicked(objsort) {
      this.sort = objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let query = search ? { ...objsort, search } : { ...objsort };
      this.$inertia.replace(
        this.route("submission-type.index", _.omitBy(query, _.isEmpty))
      );
    },
  },
  watch: {
    "form.search": {
      handler: throttle(function () {
        let query = pickBy(this.form);
        this.$inertia.replace(
          this.route(
            "submission-type.index",
            Object.keys(query).length ? query : { remember: "forget" }
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>
