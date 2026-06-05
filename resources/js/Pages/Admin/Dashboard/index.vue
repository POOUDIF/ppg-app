<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <!-- Begin Page Content -->
    <div class="container-fluid">
      <!-- Page Heading -->
      <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
          {{ translations_dashboard.dashboard }}
        </h1>
        <!-- <a
          href="#"
          class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm"
          ><i class="fa-solid fa-download fa-sm text-white-50"></i> Generate
          Report</a
        > -->
      </div>

      <!-- Content Row -->
      <div class="row">
        <!-- Earnings (Monthly) Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
          <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
              <div class="row no-gutters align-items-center">
                <div class="col">
                  <date-picker
                    v-model="form.year"
                    valueType="format"
                    format="YYYY"
                    type="year"
                    :clearable="false"
                    :default-value="new Date()"
                    :disabled-date="disabledDate"
                  ></date-picker>
                </div>
                <div class="col-auto">
                  <i class="fa-solid fa-search fa-2x text-gray-300"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Earnings (Monthly) Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
          <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
              <div class="row no-gutters align-items-center">
                <div class="col mr-2">
                  <div
                    class="text-xs font-weight-bold text-primary text-uppercase mb-1"
                  >
                    {{ translations_dashboard.branches }}
                  </div>
                  <div class="h5 mb-0 font-weight-bold text-gray-800">
                    {{ branches }}
                  </div>
                </div>
                <div class="col-auto">
                  <i class="fa-solid fa-building fa-2x text-gray-300"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Earnings (Monthly) Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
          <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
              <div class="row no-gutters align-items-center">
                <div class="col mr-2">
                  <div
                    class="text-xs font-weight-bold text-success text-uppercase mb-1"
                  >
                    {{ translations_dashboard.departments }}
                  </div>
                  <div class="h5 mb-0 font-weight-bold text-gray-800">
                    {{ departments }}
                  </div>
                </div>
                <div class="col-auto">
                  <i class="fa-solid fa-briefcase fa-2x text-gray-300"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Earnings (Monthly) Card Example -->
        <div class="col-xl-3 col-md-6 mb-4">
          <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
              <div class="row no-gutters align-items-center">
                <div class="col mr-2">
                  <div
                    class="text-xs font-weight-bold text-info text-uppercase mb-1"
                  >
                    {{ translations_dashboard.employees }}
                  </div>
                  <div class="row no-gutters align-items-center">
                    <div class="col-auto">
                      <div class="h5 mb-0 mr-3 font-weight-bold text-gray-800">
                        {{ employees }}
                      </div>
                    </div>
                    <!-- <div class="col">
                      <div class="progress progress-sm mr-2">
                        <div
                          class="progress-bar bg-info"
                          role="progressbar"
                          style="width: 50%"
                          aria-valuenow="50"
                          aria-valuemin="0"
                          aria-valuemax="100"
                        ></div>
                      </div>
                    </div> -->
                  </div>
                </div>
                <div class="col-auto">
                  <i class="fa-solid fa-users fa-2x text-gray-300"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Pending Requests Card Example -->
        <!-- <div class="col-xl-3 col-md-6 mb-4">
          <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
              <div class="row no-gutters align-items-center">
                <div class="col mr-2">
                  <div
                    class="
                      text-xs
                      font-weight-bold
                      text-warning text-uppercase
                      mb-1
                    "
                  >
                    Pending Requests
                  </div>
                  <div class="h5 mb-0 font-weight-bold text-gray-800">18</div>
                </div>
                <div class="col-auto">
                  <i class="fa-solid fa-comments fa-2x text-gray-300"></i>
                </div>
              </div>
            </div>
          </div>
        </div> -->
      </div>

      <!-- Content Employee Row -->

      <div class="row">
        <!-- Area Chart -->
        <div class="col-xl-4 col-lg-12">
          <div class="card shadow mb-4">
            <!-- Card Header - Dropdown -->
            <div
              class="card-header py-3 d-flex flex-row align-items-center justify-content-between"
            >
              <h5 class="m-0 font-weight-bold text-primary">
                {{ translations_dashboard.emp_chart }} {{ year }}
              </h5>
              <!-- <div class="dropdown no-arrow">
                <a
                  class="dropdown-toggle"
                  href="#"
                  role="button"
                  id="dropdownMenuLink"
                  data-toggle="dropdown"
                  aria-haspopup="true"
                  aria-expanded="false"
                >
                  <i
                    class="fa-solid fa-ellipsis-v fa-sm fa-fw text-gray-400"
                  ></i>
                </a>
                <div
                  class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
                  aria-labelledby="dropdownMenuLink"
                >
                  <div class="dropdown-header">Dropdown Header:</div>
                  <a class="dropdown-item" href="#">Action</a>
                  <a class="dropdown-item" href="#">Another action</a>
                  <div class="dropdown-divider"></div>
                  <a class="dropdown-item" href="#">Something else here</a>
                </div>
              </div> -->
            </div>
            <!-- Card Body -->
            <div class="card-body">
              <chart-bar-employee :year="form.year"></chart-bar-employee>
            </div>
          </div>
        </div>
        <!-- Area Chart -->
        <div class="col-xl-4 col-lg-12 mb-4">
          <div class="card shadow mb-4">
            <!-- Card Header - Dropdown -->
            <div
              class="card-header py-3 d-flex flex-row align-items-center justify-content-between"
            >
              <h5 class="m-0 font-weight-bold text-primary">
                {{ translations_dashboard.att_stats }} {{ year }}
              </h5>
              <div class="dropdown no-arrow">
                <a
                  class="dropdown-toggle"
                  href="#"
                  role="button"
                  id="dropdownMenuLink"
                  data-toggle="dropdown"
                  aria-haspopup="true"
                  aria-expanded="false"
                >
                  <i
                    class="fa-solid fa-ellipsis-v fa-sm fa-fw text-gray-400"
                  ></i>
                </a>
                <div
                  class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
                  aria-labelledby="dropdownMenuLink"
                >
                  <a class="dropdown-item" href="#" v-b-modal.bv-modal-example
                    >Fullscreen</a
                  >
                  <a class="dropdown-item" href="#">Download PNG</a>
                </div>
              </div>
            </div>
            <!-- Card Body -->
            <div class="card-body">
              <chart-bar-attendance-statistic
                :year="form.year"
              ></chart-bar-attendance-statistic>
              <b-modal
                id="bv-modal-example"
                modal-class="p-0"
                content-class="min-vh-100 border-0 rounded-0"
                dialog-class="mw-100 m-0"
                hide-footer
                lazy
              >
                <template #modal-title>
                  Using <code>$bvModal</code> Methods
                </template>
                <chart-bar-attendance-statistic-full
                  :year="form.year"
                ></chart-bar-attendance-statistic-full>
              </b-modal>
            </div>
          </div>
        </div>

        <!-- Check In/Check Out Attendance -->
        <div class="col-xl-4 col-lg-12">
          <div class="card shadow mb-4">
            <div
              class="card-header py-3 d-flex flex-row align-items-center justify-content-between"
            >
              <h5 class="m-0 font-weight-bold text-primary">
                {{ translations_dashboard.attendance_date }} {{ dateNow }}
              </h5>
            </div>
            <div class="card-body">
              <table class="table table-borderless">
                <tbody>
                  <tr>
                    <th>
                      <h3 class="font-weight-bold text-primary">
                        {{ translations_dashboard.time_in }}
                      </h3>
                    </th>
                    <td>
                      <h4 class="font-weight-bold text-primary">
                        {{ dataAttendancesNow.check_in_count }} /
                        {{ dataAttendancesNow.total }}
                      </h4>
                    </td>
                  </tr>
                  <tr>
                    <th>
                      <h3 class="font-weight-bold text-info">
                        {{ translations_dashboard.time_out }}
                      </h3>
                    </th>
                    <td>
                      <h4 class="font-weight-bold text-info">
                        {{ dataAttendancesNow.check_out_count }} /
                        {{ dataAttendancesNow.total }}
                      </h4>
                    </td>
                  </tr>
                </tbody>
              </table>
              <hr />
              <div
                class="table-responsive"
                style="display: inline-block; max-height: 210px; overflow: auto;"
              >
                <table class="table table-borderless">
                  <tbody>
                    <tr>
                      <th>#</th>
                      <th>{{ translations_dashboard.employee }}</th>
                      <th>{{ translations_dashboard.time_in }}</th>
                      <th>{{ translations_dashboard.time_out }}</th>
                    </tr>
                    <tr
                      v-for="(item, index) in dataAttendancesNow.check_in"
                      :key="item.id"
                      v-if="item.employee"
                    >
                      <th scope="row">{{ index + 1 }}</th>
                      <td>
                        {{
                          item.employee.fullname +
                            " (" +
                            item.employee.nik +
                            ")"
                        }}
                      </td>
                      <td>{{ item.check_in }}</td>
                      <td>{{ item.check_out }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Content Attendance Row -->

      <div class="row">
        <!-- Pie Chart -->
        <div class="col-lg-3 mb-4">
          <div class="card shadow mb-4">
            <!-- Card Header - Dropdown -->
            <div
              class="card-header py-3 d-flex flex-row align-items-center justify-content-between"
            >
              <h5 class="m-0 font-weight-bold text-primary">
                {{ translations_dashboard.working_loc }}
              </h5>
              <!-- <div class="dropdown no-arrow">
                <a
                  class="dropdown-toggle"
                  href="#"
                  role="button"
                  id="dropdownMenuLink"
                  data-toggle="dropdown"
                  aria-haspopup="true"
                  aria-expanded="false"
                >
                  <i
                    class="fa-solid fa-ellipsis-v fa-sm fa-fw text-gray-400"
                  ></i>
                </a>
                <div
                  class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
                  aria-labelledby="dropdownMenuLink"
                >
                  <div class="dropdown-header">Dropdown Header:</div>
                  <a class="dropdown-item" href="#">Action</a>
                  <a class="dropdown-item" href="#">Another action</a>
                  <div class="dropdown-divider"></div>
                  <a class="dropdown-item" href="#">Something else here</a>
                </div>
              </div> -->
            </div>
            <!-- Card Body -->
            <div class="card-body">
              <chart-doughnut-working-location
                :year="form.year"
              ></chart-doughnut-working-location>
            </div>
          </div>
        </div>
        <!-- Pie Chart -->
        <div class="col-lg-9 mb-4">
          <div class="card shadow mb-4">
            <!-- Card Header - Dropdown -->
            <div
              class="card-header py-3 d-flex flex-row align-items-center justify-content-between"
            >
              <h5 class="m-0 font-weight-bold text-primary">
                {{ translations_dashboard.emp_by_department }} {{ year }}
              </h5>
              <!-- <div class="dropdown no-arrow">
                <a
                  class="dropdown-toggle"
                  href="#"
                  role="button"
                  id="dropdownMenuLink"
                  data-toggle="dropdown"
                  aria-haspopup="true"
                  aria-expanded="false"
                >
                  <i
                    class="fa-solid fa-ellipsis-v fa-sm fa-fw text-gray-400"
                  ></i>
                </a>
                <div
                  class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
                  aria-labelledby="dropdownMenuLink"
                >
                  <div class="dropdown-header">Dropdown Header:</div>
                  <a class="dropdown-item" href="#">Action</a>
                  <a class="dropdown-item" href="#">Another action</a>
                  <div class="dropdown-divider"></div>
                  <a class="dropdown-item" href="#">Something else here</a>
                </div>
              </div> -->
            </div>
            <!-- Card Body -->
            <div class="card-body">
              <chart-staff-strength :year="form.year"></chart-staff-strength>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- /.container-fluid -->
  </layout>
</template>

<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import ChartBarEmployee from "@/components/admin/ChartBarEmployee";
import ChartBarAttendanceStatistic from "@/components/admin/ChartBarAttendanceStatistic";
import ChartStaffStrength from "@/components/admin/ChartStaffStrength";
import ChartDoughnutWorkingLocation from "@/components/admin/ChartDoughnutWorkingLocation";

export default {
  metaInfo: { title: "Beranda" },
  data() {
    return {};
  },
  components: {
    Layout,
    FlashMsg,
    ChartBarEmployee,
    ChartBarAttendanceStatistic,
    ChartStaffStrength,
    ChartDoughnutWorkingLocation
  },
  props: [
    "branches",
    "departments",
    "dataAttendancesNow",
    "employees",
    "translations_dashboard",
    "userinfo",
    "year",
    "__index"
  ],
  data() {
    return {
      form: {
        year: this.year.toString()
      },
      dateNow: moment()
        .locale(this.userinfo.config.locale)
        .format("dddd, MMMM Do YYYY")
    };
  },
  methods: {
    test: function() {
      alert("oke");
    },

    disabledDate(date) {
      const today = moment().year();
      const current = moment(date).year();
      if (current > today) return true;
    }
  }
};
</script>
