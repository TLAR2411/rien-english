import { getI18n } from "@/plugins/i18n";

/** "male" / "female" → Male / Female in the current screen language. */
function formatGender(genderValue) {
  const { t } = getI18n().global;
  if (genderValue === "male") return t("Male");
  if (genderValue === "female") return t("Female");
  return t("Unknown");
}

export default formatGender;
