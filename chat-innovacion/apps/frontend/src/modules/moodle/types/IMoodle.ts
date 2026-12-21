export interface IMoodleInstance {
  key: string;
  name: string;
}

export interface IMoodleConnection {
  id: number;
  instance_key: string;
  moodle_user_id: number;
  username: string;
  fullname: string;
  status: "active" | "revoked";
  last_validated_at: string | null;
}

export interface IMoodleCourse {
  id: number;
  shortname: string | null;
  fullname: string | null;
  visible: boolean | null;
  startdate: number | null;
  enddate: number | null;
}

export interface IMoodleCategory {
  id: number;
  name: string;
  parent: number | null;
  idnumber: string | null;
}

export interface IMoodleCoursePlan {
  instance_key: string;
  fullname: string;
  shortname: string;
  category_id: number;
  summary?: string;
  visible?: boolean;
  format?: string;
}

export interface IMoodleOperation {
  id: number;
  instance_key: string;
  type: "create_course";
  status: "pending" | "executing" | "completed" | "rejected" | "failed";
  plan: Omit<IMoodleCoursePlan, "instance_key" | "category_id"> & { categoryid: number };
  result: { id: number; shortname: string; fullname: string; categoryid: number } | null;
  approved_at: string | null;
  error_code: string | null;
}

export interface IMoodleGradeCriterionResult {
  id: string;
  description: string;
  max_points: number;
  score: number;
  evidence_quote: string;
  comment: string;
}

export interface IMoodleGradeEvaluation {
  id: number;
  instance_key: string;
  course_id: number;
  assignment_id: number;
  submission_id: number;
  moodle_user_id: number;
  status: "evaluating" | "pending" | "modified" | "rejected" | "publishing" | "published" | "failed";
  grade_proposed: number | null;
  grade_final: number | null;
  max_grade: number;
  feedback: string | null;
  criteria_results: IMoodleGradeCriterionResult[] | null;
  approved_at: string | null;
  published_at: string | null;
  error_code: string | null;
}
