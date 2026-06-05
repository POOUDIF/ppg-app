<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ title }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <b-row>
      <b-col :class="isMobileDevice() ? 'col-12' : 'col'">
        <div class="row">
          <div class="col-12">
            <b-card>
              <keep-alive>
                <div class="row">
                  <div class="col-12">
                    <div :class="isMobileDevice() ? '' : 'row'">
                      <div
                        :class="
                          isMobileDevice()
                            ? 'col-lg-3 col-xs-12 mt-3'
                            : 'col-lg-3 col-xs-12 mt-3 ml-2'
                        "
                      >
                        <search v-model="form.search" @reset="reset" />
                      </div>
                    </div>
                    <!-- table news -->
                    <div class="table-responsive">
                      <table class="table mt-4">
                        <thead>
                          <tr>
                            <th scope="col">#</th>
                            <th scope="col">
                              <th-item-sort
                                :title="translations_overtime.overtime"
                                itemkey="code"
                                :sort="sort"
                                :sortdir="sortdir"
                                @sort:clicked="actionSortClicked"
                              />
                            </th>
                            <th scope="col" class="text-primary">{{ translations_overtime.employee }}</th>
                            <th scope="col" class="text-primary">
                              {{ translations_overtime.type }}
                            </th>
                            <th scope="col" class="text-primary">{{ translations_overtime.date }}</th>
                            <th scope="col" class="text-primary">{{ translations_overtime.purpose }}</th>
                            <th scope="col">
                              <th-item-sort
                                :title="translations_overtime.created_at"
                                itemkey="created_at"
                                :sort="sort"
                                :sortdir="sortdir"
                                @sort:clicked="actionSortClicked"
                              />
                            </th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr
                            v-for="(item, index) in dataOvertimes.data"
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
                                :href="route(__preview, item.id_submission)"
                              >
                                {{ item.code }}
                              </inertia-link>
                              <b-badge
                                v-if="item.status == 'approve'"
                                variant="success"
                                >{{ translations_overtime.approved }}</b-badge
                              >
                            </td>
                            <td>
                              {{ setFullName(item.firstname, item.lastname) }}
                            </td>
                            <td>
                              {{ item.overtime_type }}
                            </td>
                            <td>
                                {{ formatDate(item.date_range) }}
                            </td>
                            <td>
                              {{ item.purpose }}
                            </td>
                            <td>
                              {{
                                item.created_at | moment("DD/MM/YYYY h:mm:ss a")
                              }}
                            </td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                    <Pagination :links="dataOvertimes.links" />
                  </div>
                </div>
              </keep-alive>
            </b-card>
          </div>
        </div>
      </b-col>
    </b-row>
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
import Search from "@/components/Search";
import throttle from "lodash/throttle";
import mapValues from "lodash/mapValues";

export default {
  props: [
    "breadcrumbItems",
    "currentSort",
    "currentSortDir",
    "dataBranch",
    "dataOvertimes",
    "errors",
    "filters",
    "flash",
    "perPage",
    "translations_overtime",
    "userinfo",
    "__preview",
  ],
  metaInfo: { title: "Overtime List" },
  data() {
    return {
      form: {
        search: this.filters.search
      },
      dataEmpOvt: null,
      sort: null,
      sortdir: null,
      title: this.translations_overtime.list,
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search
  },
  mounted() {
    this.sort = this.currentSort;
    this.sortdir = this.currentSortDir;
  },
  methods: {
    formatDate(date_range) {
        return JSON.parse(date_range);
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    setFullName(firstname, lastname) {
      return firstname.toUpperCase() + " " + lastname.toUpperCase();
    },
    actionSortClicked(objsort) {
      this.sort = objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let query = search ? { ...objsort, search } : { ...objsort };
      this.$inertia.replace(
        this.route("overtime-list.index", _.omitBy(query, _.isEmpty))
      );
    },
  },
  watch: {
    form: {
      handler: throttle(function () {
        let query = this.form.search;
        this.$inertia.replace(
          this.route(
            "overtime-list.index",
            query
              ? {
                  search: query
                }
              : {
                  remember: "forget",
                }
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>
