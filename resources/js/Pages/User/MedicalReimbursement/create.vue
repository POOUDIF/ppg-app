<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Form Medical Reimbursement</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-8">
        <b-card>
          <keep-alive>
            <div class="row">
              <div class="col-12">
                <div class="row">
                  <div class="col-12">
                    <inertia-link
                      :href="route(url_create)"
                      class="btn btn-primary my-2 float-right"
                    >
                      <i class="fas fa-plus"></i>
                      Add Item</inertia-link
                    >
                  </div>
                </div>
                <!-- table news -->
                <table class="table mt-4">
                  <thead>
                    <tr>
                      <th scope="col">#</th>
                      <th scope="col">Nama Pasien</th>
                      <th scope="col">Hubungan Keluarga</th>
                      <th scope="col">Diagnosa</th>
                      <th scope="col">Kode Pengobatan</th>
                      <th scope="col">Jumlah Claim</th>
                      <th scope="col">Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>1</td>
                      <td>HR-20-32-1</td>
                      <td>HR-20-32-1</td>
                      <td>HR-20-32-1</td>
                      <td>HR-20-32-1</td>
                      <td>HR-20-32-1</td>
                      <td>HR-20-32-1</td>
                    </tr>
                  </tbody>
                </table>
                <!-- <Pagination :links="dataOutpatient.links" /> -->
              </div>
            </div>
          </keep-alive>
        </b-card>
      </div>
      <b-col cols="4">
        <b-card>
          <keep-alive>
            <b-col>
              <h4 class="mb-0">Medical Reimbursement Quota</h4>
              <table class="table mt-4">
                <thead>
                  <tr>
                    <th scope="col">Reimburse Type</th>
                    <th scope="col">Amount</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <th>Outpatient</th>
                    <td>{{ 5000000 | currency }}</td>
                  </tr>
                  <tr>
                    <th>Glasses</th>
                    <td>{{ 500000 | currency }}</td>
                  </tr>
                </tbody>
              </table>
            </b-col>
          </keep-alive>
        </b-card>
      </b-col>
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
  props: ["flash", "breadcrumbItems", "userinfo", "filters", "perPage"],
  metaInfo: { title: "Admin Employee" },
  data() {
    return {
      tabIndexCfgHome: 0,
      form: {
        // search: this.filters.search,
      },
      dataOutpatient: [],
      isCheched: false,
      submitState: false,
      url_create: "profile.medical-reimbursement.draft.index",
      url_destroy: "profile.medical-reimbursement.draft.index",
      url_index: "profile.medical-reimbursement.draft.index",
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
  },
  methods: {
    submitDelete(id) {
      this.$inertia.delete(route(this.url_destroy, id));
    },
    submitDeleteAll(idx) {
      //   this.$inertia.delete(route("admin.post.news.delete-all", idx.join()));
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    showMsgBoxDelete: function (id) {
      this.$bvModal
        .msgBoxConfirm(
          "Please confirm that you want to delete this employee.",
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
  },
  watch: {
    form: {
      handler: throttle(function () {
        let query = pickBy(this.form);
        this.$inertia.replace(
          this.route(
            this.url_index,
            Object.keys(query).length ? query : { remember: "forget" }
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>