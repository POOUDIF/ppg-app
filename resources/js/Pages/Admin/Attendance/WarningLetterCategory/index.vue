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
                      v-b-modal.modal-form-warning-letter-category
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
                            title="Name"
                            itemkey="name"
                            :sort="sort"
                            :sortdir="sortdir"
                            @sort:clicked="actionSortClicked"
                          />
                        </th>
                        <th scope="col">
                          <th-item-sort
                            title="Active Month"
                            itemkey="active_month"
                            :sort="sort"
                            :sortdir="sortdir"
                            @sort:clicked="actionSortClicked"
                          />
                        </th>
                        <th scope="col" class="text-primary">
                          Next Level
                        </th>
                        <th scope="col" class="text-primary">
                          {{ translations_ref.action }}
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="(item, index) in dataWLCategories.data"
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
                          {{ item.active_month }}
                        </td>
                        <td>
                          <span
                            v-if="item.parent"
                            class="badge badge-primary"
                            >{{ item.parent.name }}</span
                          >
                        </td>
                        <td>
                          <div class="dropdown">
                            <b-button-group size="sm">
                              <b-button
                                v-b-modal.modal-form-warning-letter-category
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
                <Pagination :links="dataWLCategories.links" />
              </div>
            </div>
          </keep-alive>
        </b-card>
      </div>
    </div>
    <modal-form-warning-letter-category
      :indexWLCategory="itemClicked"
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
import ModalFormWarningLetterCategory from "@/components/ModalFormWarningLetterCategory.vue";

export default {
  props: [
    "dataWLCategories",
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
  metaInfo: { title: "Warning Letter Category" },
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
      title: "Warning Letter Category"
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    ModalFormWarningLetterCategory
  },
  mounted() {
    this.sort = this.currentSort;
    this.sortdir = this.currentSortDir;
  },
  methods: {
    submitDelete(id) {
      this.$inertia.delete(
        route("attendance.warning-letter-category.destroy", id)
      );
    },
    submitDeleteAll(idx) {
      //   this.$inertia.delete(route("post.news.delete-all", idx.join()));
    },
    showMsgBoxDelete: function(id) {
      this.$bvModal
        .msgBoxConfirm(
          "Please confirm that you want to delete this warning letter category.",
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okVariant: "danger",
            okTitle: this.translations_ref.yes,
            cancelTitle: this.translations_ref.no,
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true
          }
        )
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
          "attendance.warning-letter-category.index",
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
            "attendance.warning-letter-category.index",
            query ? { search: query } : { remember: "forget" }
          )
        );
      }, 150),
      deep: true
    }
  }
};
</script>
