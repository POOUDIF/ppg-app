<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ translations_leave.handover }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card>
          <keep-alive>
            <div class="row">
              <div class="col-12">
                <!-- table news -->
                <div class="table-responsive">
                  <table class="table mt-4">
                    <thead>
                      <tr>
                        <th scope="col">#</th>
                        <th scope="col">{{ translations_leave.leave }}</th>
                        <th scope="col">{{ translations_leave.from }}</th>
                        <th scope="col">{{ translations_leave.reason }}</th>
                        <th scope="col">{{ translations_leave.date }}</th>
                        <th scope="col">{{ translations_leave.action }}</th>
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
                          {{ item.code }}
                        </td>
                        <td>
                          {{ setFullName(item.firstname, item.lastname) }}
                        </td>
                        <td>
                          {{ item.reason }}
                        </td>
                        <td>
                          {{ item.from | moment("dddd, MMMM Do YYYY") }}
                          -
                          {{ item.until | moment("dddd, MMMM Do YYYY") }}
                        </td>
                        <td>
                          <div class="dropdown">
                            <b-button-group size="sm">
                              <b-button
                                href="#"
                                variant="secondary"
                                @click="showMsgBoxAccept(item.id_submission)"
                                ><i class="fa fa-check" aria-hidden="true"></i
                              ></b-button>
                              <b-button
                                href="#"
                                variant="danger"
                                @click="showMsgBoxReject(item.id_submission)"
                                ><i class="fa fa-xmark" aria-hidden="true"></i
                              ></b-button>
                            </b-button-group>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <Pagination :links="dataLeaves.links" />
              </div>
            </div>
          </keep-alive>
        </b-card>
      </div>
    </div>
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
import throttle from "lodash/throttle";
import pickBy from "lodash/pickBy";
import mapValues from "lodash/mapValues";

export default {
  props: [
    "dataLeaves",
    "flash",
    "filters",
    "breadcrumbItems",
    "userinfo",
    "errors",
    "holidays",
    "perPage",
    "translations_leave",
    "__accepting",
    "__index",
  ],
  metaInfo: { title: "Leave Handover" },
  data() {
    return {
      //   form: {
      //     search: this.filters.search,
      //   },
      //   leave: {},
      //   sort: null,
      //   sortdir: null,
      form: {},
      itemClicked: null,
      submitState: false,
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
  },
  mounted() {
    this.sort = this.currentSort;
    this.sortdir = this.currentSortDir;
    moment.locale(this.userinfo.config.locale);
  },
  methods: {
    showMsgBoxAccept: function (id) {
      let status = true;
      this.$bvModal
        .msgBoxConfirm(
          this.translations_leave.msg_approve_handover,
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okTitle: this.translations_leave.yes,
            cancelTitle: this.translations_leave.no,
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true,
          }
        )
        .then((value) => {
          value && this.submitAccept(id, status);
        })
        .catch((err) => {});
    },
    setFullName(firstname, lastname) {
        return firstname.toUpperCase() + " " + lastname.toUpperCase();
    },
    submitAccept(id, status) {
      this.form = Object.assign({}, this.form, {
        id_submission: id,
        status: status,
      });
      this.$inertia.put(route(this.__accepting, this.form));
    },
    submitReject(id, status) {
      this.form = Object.assign({}, this.form, {
        id_submission: id,
        status: status,
      });
      this.$inertia.put(route(this.__accepting, this.form));
    },
    showMsgBoxReject: function (id) {
      let status = false;
      this.$bvModal
        .msgBoxConfirm(
          this.translations_leave.msg_reject_handover,
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okVariant: "danger",
            okTitle: this.translations_leave.yes,
            cancelTitle: this.translations_leave.no,
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true,
          }
        )
        .then((value) => {
          value && this.submitReject(id, status);
        })
        .catch((err) => {
          // An error occurred
        });
    },
    // reset() {
    //   this.form = mapValues(this.form, () => null);
    // },
    // actionSortClicked(objsort) {
    //   this.sort = objsort.sort;
    //   this.sortdir = objsort.sortdir;
    //   let search = this.form.search;
    //   let query = search ? { ...objsort, search } : { ...objsort };
    //   this.$inertia.replace(
    //     this.route("leave.draft.index", _.omitBy(query, _.isEmpty))
    //   );
    // },
  },
  //   watch: {
  //     "form.search": {
  //       handler: throttle(function () {
  //         let query = pickBy(this.form);
  //         this.$inertia.replace(
  //           this.route(
  //             "leave.draft.index",
  //             Object.keys(query).length ? query : { remember: "forget" }
  //           )
  //         );
  //       }, 150),
  //       deep: true,
  //     },
  //   },
};
</script>
