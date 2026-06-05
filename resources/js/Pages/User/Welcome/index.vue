<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div>
      <b-col class="text-center mb-5">
        <h3 class="mb-2">Welcome to HRIS</h3>
        <span class="text-muted">
          Please complete personal information below
        </span>
        <hr />
      </b-col>
      <vue-good-wizard
        :steps="steps"
        :onNext="nextClicked"
        :onBack="backClicked"
        finalStepLabel="Finish"
      >
        <div slot="page1">
          <welcome-form-wizard-1
            :userinfo="userinfo"
            :errors="errors"
            @submit="actionOnSubmitWizard1"
          />
        </div>
        <div slot="page2">
          <welcome-form-wizard-2
            :userinfo="userinfo"
            :errors="errors"
            :can="can"
          />
        </div>
        <div slot="page3">
          <welcome-form-wizard-3
            :userinfo="userinfo"
            :errors="errors"
            :can="can"
          />
        </div>
        <div slot="page4">
          <welcome-form-wizard-4
            :userinfo="userinfo"
            :errors="errors"
            :_token="_token"
            :can="can"
          />
        </div>
      </vue-good-wizard>
    </div>
  </layout>
</template>

<script>
import Layout from "@/Shared/UserWelcomeLayout"; //import layouts
import { GoodWizard } from "vue-good-wizard";
import FlashMsg from "@/components/Alert";
import ModalFormEmpHistory from "@/components/ModalFormEmpHistory";
import WelcomeFormWizard1 from "@/components/WelcomeFormWizard1";
import WelcomeFormWizard2 from "@/components/WelcomeFormWizard2";
import WelcomeFormWizard3 from "@/components/WelcomeFormWizard3";
import WelcomeFormWizard4 from "@/components/WelcomeFormWizard4";

export default {
  metaInfo: { title: "Welcome" },
  data() {
    return {
      timelinecolor: {
        success: "#1cc88a",
        info: "#36b9cc",
        danger: "#e74a3b",
        warning: "#f6c23e",
      },
      steps: [
        {
          label: "Personal Information",
          slot: "page1",
        },
        {
          label: "Detail Information",
          slot: "page2",
        },
        {
          label: "Directions",
          slot: "page3",
        },
        {
          label: "Finish",
          slot: "page4",
        },
      ],
      submitWizard1: false,
    };
  },
  components: {
    Layout,
    WelcomeFormWizard1,
    WelcomeFormWizard2,
    WelcomeFormWizard3,
    WelcomeFormWizard4,
    FlashMsg,
    "vue-good-wizard": GoodWizard,
  },
  props: ["userinfo", "errors", "_token", "can"],
  methods: {
    nextClicked(currentPage) {
      if (currentPage == 0) {
        return !this.submitWizard1;
      }

      if (currentPage == 3) {
        this.$inertia.visit(route("finish-setup"), { method: "get" });
      }

      return true; //return false if you want to prevent moving to next page
    },
    backClicked(currentPage) {
      return true; //return false if you want to prevent moving to previous page
    },
    actionOnSubmitWizard1(submit) {
      this.submitWizard1 = submit;
    },
  },
};
</script>
<style>
.wizard__body__actions a {
  background-color: #4e73df !important;
}

.wizard__body__actions a.final-step {
  background-color: #4e73df !important;
}

.wizard__step__indicator {
  background-color: #c1c1c7 !important;
}

.wizard__step.active .wizard__step__indicator {
  background-color: #4e73df !important;
}

.wizard__step.active:not(:first-child) .wizard__step__line {
  background-color: #7791df !important;
}

.wizard__step:not(:first-child) .wizard__step__line {
  background-color: #c1c1c7 !important;
}

.wizard__body {
  margin-top: 30px;
  min-height: 200px !important;
  margin-left: 12px !important;
  margin-right: 12px !important;
  border: 1px solid #c9d2da !important;
}
</style>
