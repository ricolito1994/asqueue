import { useState, useMemo, useRef } from "react";
import { notification } from "antd";
import { StudentService } from "@/app/services/OneQueue/StudentService";
import { 
    ArrowLeftToLine, 
    Send, 
    ChartNoAxesColumnIncreasing, 
    Loader2 
} from "lucide-react";

interface EnrollmentFormProps {
    setStudentResult: any;
    setCurrentNavigation: any;
    setIsCheckEnrollmentProgress: any;
    onBack: any;
    clearForm: any;
    form: any;
    setForm: any;
    errors: any;
    setErrors: any;
}

const EnrollmentForm: React.FC<EnrollmentFormProps> = ({
    setStudentResult,
    setCurrentNavigation,
    setIsCheckEnrollmentProgress,
    onBack,
    clearForm,
    form,
    setForm,
    errors,
    setErrors,
}): React.ReactElement => {
    const [api, contextHolder] = notification.useNotification();

    const studentService = useRef<any>(new StudentService(null));

    const yearLevels = [
        { id: 1, name: "1st Year" },
        { id: 2, name: "2nd Year" },
        { id: 3, name: "3rd Year" },
    ];

    const colleges = [{ id: 1, name: "College of Maritime" }];

    const courses = [
        { id: 1, college_id: 1, name: "BS Marine Transportation" },
        { id: 2, college_id: 1, name: "BS Marine Engineering" },
    ];

    const [isSubmitting, setIsSubmitting] = useState(false);

    const [submitAction, setSubmitAction] = useState("");

    // only show courses under the selected college
    const filteredCourses = useMemo(() => courses.filter((c) => c.college_id === form.college_id), [form.college_id]);

    const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
        const { name, value, type } = e.target;

        if (type === "checkbox") {
            const checked = (e.target as HTMLInputElement).checked;
            setForm((prev: any) => ({ ...prev, [name]: checked ? 1 : 0 }));
            return;
        }

        if (e.target.tagName === "SELECT") {
            const num = value === "" ? "" : Number(value);
            setForm((prev: any) => ({
                ...prev,
                [name]: num,
                // reset course when college changes
                ...(name === "college_id" ? { course_id: "" } : {}),
            }));
            return;
        }

        setForm((prev: any) => ({ ...prev, [name]: value }));
    };

    const handleSubmit = async (e: any) => {
        e.preventDefault();

        const submitter = (e.nativeEvent as SubmitEvent).submitter as HTMLButtonElement | null;
        const action = submitter?.value; // "create" | "check"
        setSubmitAction(action ?? '')
        try {
            setErrors({});
            setIsSubmitting(true);

            // let data = JSON.stringify(form);

            let toSubmitFormData = { ...form, school_year_id: 1, semester_id: 1 };

            let student = null;

            if (action === "create") {
                student = await studentService.current.create(toSubmitFormData);
            } else if (action === "check") {
                student = await studentService.current.findStudent(null, { params: toSubmitFormData });
                setIsCheckEnrollmentProgress(true);
            }

            setStudentResult(student?.data);

            setCurrentNavigation("final");

            clearForm();
        } catch (e: any) {
            const data = e.response?.data;

            if (data.errors) setErrors(data.errors);

            api.error({
                message: "Submission failed",
                description: "Something went wrong. Please try again.",
            });

            if (data.message) {
                api.error({
                    message: "Submission failed",
                    description: e.response?.data.message,
                });
                return;
            }
        } finally {
            setIsSubmitting(false);
        }
    };

    // fields that have an input on the form
    const formFields = [
        "firstname",
        "middlename",
        "lastname",
        "year_level_id",
        "college_id",
        "course_id",
        "is_transfer_student",
    ];

    // errors with no matching input (school_year_id, semester_id, ...)
    const otherErrors = Object.entries(errors)
        .filter(([field]) => !formFields.includes(field))
        .flatMap(([, messages]) => messages);

    /*const fieldClass = (field: string) =>
        `w-full bg-white border-2 rounded-xl px-4 py-2.5 text-gray-800 focus:outline-none transition ${
            errors[field] ? "border-red-500 focus:border-red-500" : "border-[#D1D9F0] focus:border-blue-500"
        }`;*/

    const FieldError = ({ field }: { field: string }) =>
        errors[field] ? <p className="text-red-500 text-sm mt-1">{errors[field][0]}</p> : null;

    return (
        <div className="w-full max-w-10xl mx-auto my-14 px-4">
            {contextHolder}
            <div className="text-center mb-8">
                <h1 className="text-4xl font-bold text-gray-800 mb-2">Student Enrollment</h1>
                <p className="text-gray-500 text-lg">Please fill in your details below.</p>
            </div>
            <form onSubmit={handleSubmit} className="bg-white border-2 border-[#D1D9F0] rounded-2xl p-6 space-y-5">
                {/* NAME */}
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            First Name <span className="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="firstname"
                            value={form.firstname}
                            onChange={handleChange}
                            placeholder="Juan"
                            className="w-full bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-2.5 text-gray-800 focus:outline-none focus:border-blue-500 transition"
                        />
                        <FieldError field="firstname" />
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">Middle Name</label>
                        <input
                            type="text"
                            name="middlename"
                            value={form.middlename}
                            onChange={handleChange}
                            placeholder="Santos"
                            className="w-full bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-2.5 text-gray-800 focus:outline-none focus:border-blue-500 transition"
                        />
                        <FieldError field="middlename" />
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Last Name <span className="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="lastname"
                            placeholder="Dela Cruz"
                            value={form.lastname}
                            onChange={handleChange}
                            className="w-full bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-2.5 text-gray-800 focus:outline-none focus:border-blue-500 transition"
                        />
                        <FieldError field="lastname" />
                    </div>
                </div>

                {/* YEAR LEVEL */}
                <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">
                        Year Level <span className="text-red-500">*</span>
                    </label>
                    <select
                        name="year_level_id"
                        value={form.year_level_id}
                        onChange={handleChange}
                        className="w-full bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-2.5 text-gray-800 focus:outline-none focus:border-blue-500 transition"
                    >
                        <option value="">Select year level</option>
                        {yearLevels.map((y) => (
                            <option key={y.id} value={y.id}>
                                {y.name}
                            </option>
                        ))}
                    </select>
                    <FieldError field="year_level_id" />
                </div>

                {/* COLLEGE + COURSE */}
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            College <span className="text-red-500">*</span>
                        </label>
                        <select
                            name="college_id"
                            value={form.college_id}
                            onChange={handleChange}
                            className="w-full bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-2.5 text-gray-800 focus:outline-none focus:border-blue-500 transition"
                        >
                            <option value="">Select college</option>
                            {colleges.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.name}
                                </option>
                            ))}
                        </select>
                        <FieldError field="college_id" />
                    </div>
                    <div>
                        <label className="block text-sm font-medium text-gray-700 mb-1">
                            Course <span className="text-red-500">*</span>
                        </label>
                        <select
                            name="course_id"
                            value={form.course_id}
                            onChange={handleChange}
                            disabled={form.college_id === ""}
                            className="w-full bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-2.5 text-gray-800 focus:outline-none focus:border-blue-500 transition"
                        >
                            <option value="">
                                {form.college_id === "" ? "Select a college first" : "Select course"}
                            </option>
                            {filteredCourses.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.name}
                                </option>
                            ))}
                        </select>
                        <FieldError field="course_id" />
                    </div>
                </div>

                {/* TRANSFER STUDENT */}
                <label className="flex items-center gap-3 cursor-pointer select-none">
                    <input
                        type="checkbox"
                        name="is_transfer_student"
                        checked={form.is_transfer_student === 1}
                        onChange={handleChange}
                        className="w-5 h-5 accent-blue-600 cursor-pointer"
                    />
                    <span className="text-gray-700 font-medium">I am a transfer student</span>
                </label>
                <FieldError field="is_transfer_student" />

                {/* BUTTONS */}
                <div className="max-w-xs mx-auto flex flex-col gap-2 pt-2">
                    <button
                        type="submit"
                        name="action"
                        value="create"
                        disabled={isSubmitting}
                        className="w-full flex items-center gap-3 bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-3 text-left
                                   hover:border-blue-500 hover:bg-blue-50 transition
                                   disabled:opacity-60 disabled:cursor-not-allowed
                                   focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                    >
                        <div className="w-9 h-9 shrink-0 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center">
                            {!(isSubmitting && submitAction == 'create') ? (
                                <Send className="w-5 h-5" />
                            ) : (
                                <Loader2 className="w-5 h-5 animate-spin" />
                            )}
                        </div>
                        <span className="text-base font-semibold text-gray-800">
                            {isSubmitting && submitAction == 'create' ? "Submitting..." : "Submit Student"}
                        </span>
                    </button>

                    <button
                        type="submit"
                        name="action"
                        value="check"
                        disabled={isSubmitting}
                        className="w-full flex items-center gap-3 bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-3 text-left
                                   hover:border-blue-500 hover:bg-blue-50 transition
                                   disabled:opacity-60 disabled:cursor-not-allowed
                                   focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                    >
                        <div className="w-9 h-9 shrink-0 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center">
                            {!(isSubmitting && submitAction == 'check') ? (
                                <ChartNoAxesColumnIncreasing className="w-5 h-5" />                                
                            ) : (
                                <Loader2 className="w-5 h-5 animate-spin" />
                            )}
                        </div>
                        <span className="text-base font-semibold text-gray-800">
                            {isSubmitting && submitAction == 'check' ? "Retrieving Enrollment Progress..." : "Check Enrollment Progress"}
                        </span>
                    </button>

                    <button
                        type="button"
                        disabled={isSubmitting}
                        className="w-full flex items-center gap-3 bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-3 text-left
                                   hover:border-blue-500 hover:bg-blue-50 transition
                                   disabled:opacity-60 disabled:cursor-not-allowed
                                   focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                        onClick={() => onBack()}
                    >
                        <div className="w-9 h-9 shrink-0 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center">
                            <ArrowLeftToLine className="w-5 h-5" />
                        </div>
                        <span className="text-base font-semibold text-gray-800">Back</span>
                    </button>
                </div>
            </form>
        </div>
    );
};

export default EnrollmentForm;
