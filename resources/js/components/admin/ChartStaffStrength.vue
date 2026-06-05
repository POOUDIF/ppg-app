<template>
  <b-overlay :show="loading" opacity="0.6" spinner spinner-variant="primary">
    <Doughnut
      :chart-options="chartOptions"
      :chart-data="chartData"
      :chart-id="chartId"
      :dataset-id-key="datasetIdKey"
      :plugins="plugins"
      :css-classes="cssClasses"
      :styles="styles"
      :width="width"
      :height="height"
    />
  </b-overlay>
</template>

<script>
import { Doughnut } from "vue-chartjs/legacy";

import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  ArcElement,
  CategoryScale,
} from "chart.js";

ChartJS.register(Title, Tooltip, Legend, ArcElement, CategoryScale);

export default {
  data() {
    return {
      dataChart: {},
      loading: false,
    };
  },
  name: "DoughnutChart",
  components: {
    Doughnut,
  },
  props: {
    chartId: {
      type: String,
      default: "doughnut-chart",
    },
    datasetIdKey: {
      type: String,
      default: "label",
    },
    width: {
      type: Number,
      default: 400,
    },
    height: {
      type: Number,
      default: 400,
    },
    cssClasses: {
      default: "",
      type: String,
    },
    styles: {
      type: Object,
      default: () => {},
    },
    plugins: {
      type: Object,
      default: () => {},
    },
    // dataEmployeesByDepartment: {
    //   type: Array,
    //   default: () => [],
    // },
    year: {
      default: "",
      type: String,
    },
  },
  mounted() {
    this.getData();
  },
  watch: {
    year: function () {
      this.getData();
    },
  },
  computed: {
    chartData() {
      return {
        labels: _.map(
          _.filter(this.dataChart, (item) => {
            return item.department_name != "NULL";
          }),
          (employeeByDepartment) =>
            employeeByDepartment.department_name.toUpperCase()
        ),
        datasets: [
          {
            backgroundColor: [
              "#36B9CC",
              "#F25F5C",
              "#F6C23E",
              "#247BA0",
              "#4E73DF",
            ],
            data: _.map(
              _.filter(this.dataChart, (item) => {
                return item.department_name != "NULL";
              }),
              "total_employee"
            ),
          },
        ],
      };
    },
    chartOptions() {
      return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: "right",
          },
        },
      };
    },
  },
  methods: {
    getData() {
      this.loading = true;
      Promise.all([this.getDataChart()]).then((results) => {
        this.loading = false;
        this.dataChart = { ...results[0].data };
      });
    },
    getDataChart: async function () {
      return axios.get(route("dashboard.employee-by-department", this.year));
    },
  },
};
</script>
