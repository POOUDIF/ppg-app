<template>
  <b-overlay
    :show="loading"
    opacity="0.6"
    spinner
    spinner-variant="primary"
  >
    <Bar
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
import { Bar } from "vue-chartjs/legacy";

import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  BarElement,
  CategoryScale,
  LinearScale,
} from "chart.js";

ChartJS.register(
  Title,
  Tooltip,
  Legend,
  BarElement,
  CategoryScale,
  LinearScale
);

export default {
  data() {
    return {
      dataChart: {},
      loading: false,
    };
  },
  name: "BarChart",
  components: {
    Bar,
  },
  props: {
    chartId: {
      type: String,
      default: "bar-chart",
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
    // data: {
    //   type: Object,
    //   required: true,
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
        labels: [
          "January",
          "February",
          "March",
          "April",
          "May",
          "June",
          "July",
          "August",
          "September",
          "October",
          "November",
          "December",
        ],
        datasets: [
          {
            label: "Present",
            backgroundColor: "#4e73df",
            data: this.dataChart.present,
          },
          {
            label: "Leave",
            backgroundColor: "#36b9cc",
            data: this.dataChart.leave,
          },
          {
            label: "Permit",
            backgroundColor: "#f6c23e",
            data: this.dataChart.permit,
          },
          {
            label: "Absent",
            backgroundColor: "#e74a3b",
            data: this.dataChart.absent,
          },
        ],
      };
    },
    chartOptions() {
      return {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          x: {
            stacked: true,
          },
          y: {
            stacked: true,
          },
        },
        indexAxis: "y",
        plugins: {
          legend: {
            position: "right",
          },
          title: {
            display: true,
            text: "Attendance Statistic",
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
      return axios.get(route("dashboard.attendance-statistic", this.year));
    },
  },
};
</script>
