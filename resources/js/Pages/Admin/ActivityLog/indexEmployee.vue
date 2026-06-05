<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ translations_ref.emp_log }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <div>
          <b-card>
            <keep-alive>
              <div class="row">
                <div class="col-12">
                  <div class="col-lg-3 col-xs-12 mt-3">
                    <search v-model="form.search" @reset="reset" />
                  </div>
                  <!-- table news -->
                  <table class="table mt-4">
                    <thead>
                      <tr>
                        <th scope="col">#</th>
                        <th scope="col">{{ translations_ref.desc }}</th>
                        <th scope="col">{{ translations_ref.timestamp }}</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="(item, index) in activities.data"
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
                          <inertia-link
                            v-if="item.subject"
                            class="font-bold"
                            :href="route('employee.show', item.subject.id)"
                          >
                            {{ item.subject.nik }} |
                            {{ item.subject.firstname }}
                            {{ item.subject.lastname }}
                          </inertia-link>
                          <span v-else-if="item.subject_id"> id {{ item.subject_id }} </span>

                          {{ item.description }} by
                          <span class="text-danger font-bold">{{
                            item.causer.email
                          }}</span>
                        </td>
                        <td>
                          {{ item.created_at | moment("D/M/Y h:m:s") }}
                        </td>
                      </tr>
                    </tbody>
                  </table>
                  <Pagination :links="activities.links" />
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

export default {
  props: [
    "activities",
    "flash",
    "breadcrumbItems",
    "translations_ref",
    "userinfo",
    "filters",
    "perPage"
  ],
  metaInfo: { title: "Admin Department" },
  data() {
    return {
      tabIndexCfgHome: 0,
      form: {
        search: this.filters.search
      },
      isCheched: false
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search
  },
  methods: {
    submitDelete(id) {
      this.$inertia.delete(route(this.__destroy, id));
    },
    submitDeleteAll(idx) {
      //   this.$inertia.delete(route("post.news.delete-all", idx.join()));
    },
    showMsgBoxDelete: function(id) {
      this.$bvModal
        .msgBoxConfirm(
          "Please confirm that you want to delete this department.",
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
    }
  },
  watch: {
    form: {
      handler: throttle(function() {
        let query = pickBy(this.form);
        this.$inertia.replace(
          this.route(
            this.__index,
            Object.keys(query).length ? query : { remember: "forget" }
          )
        );
      }, 150),
      deep: true
    }
  }
};
</script>
