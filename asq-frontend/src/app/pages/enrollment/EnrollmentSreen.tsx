import React, { 
  useState, 
  useRef, 
} from "react";
import { useClock } from "@hooks/useClock";
import EnrollmentSteps from "./EnrollmentSteps";
import EnrollmentForm from "./EnrollmentForm";
import EnrollmentStudentLookupForm from "./EnrollmentStudentLookupForm";
import { 
  FileText, 
  ShipWheel, 
} from 'lucide-react';
import ConditionalRenderingLayout from "@/app/layouts/ConditionalRenderingLayout";
import { StudentService } from "@/app/services/OneQueue/StudentService";

type EnrollmentFormType = {
    firstname: string;
    lastname: string;
    middlename: string;
    year_level_id: number | "";
    is_transfer_student: number;
    college_id: number | "";
    course_id: number | "";
};

const initialForm: EnrollmentFormType = {
    firstname: "",
    lastname: "",
    middlename: "",
    year_level_id: "",
    is_transfer_student: 0,
    college_id: "",
    course_id: "",
};

const EnrollmentScreen: React.FC = (): React.ReactElement => {
    const t = useClock();
    const [currentNavigation, setCurrentNavigation] = useState<String>('main')
    const [studentResult, setStudentResult] = useState<any>({});
    const [isCheckEnrollmentProgress, setIsCheckEnrollmentProgress] = useState<boolean>(false);
    const [form, setForm] = useState<EnrollmentFormType>(initialForm);
    const [errors, setErrors] = useState<Record<string, string[]>>({});
    const studentService = useRef(new StudentService(null));

    const actions = [
        {
            id: "enroll",
            title: "Proceed to Enrollment",
            description: "Enroll to JBLCF this semester",
            icon: FileText,
            onClick: () => {
                setCurrentNavigation("enrollment")
            },
        },
        {
            id: "status",
            title: "Resume Enrollment",
            description: "Re-Enter your full details",
            icon: FileText,
            onClick: () => {
                setCurrentNavigation("lookup")
            },
        },
    ];

    const clearForm = () => {
        setForm(initialForm);
        setErrors({});
    };

    const onBack = () => {
        setCurrentNavigation('main')
        clearForm()
        setStudentResult({})
        setIsCheckEnrollmentProgress(false)
    }

    return (
        <div className="min-h-screen bg-[#F0F4FF] flex flex-col">
            {/* HEADER */}
            <header className="bg-white border-b border-[#D1D9F0] p-3 flex items-center justify-between">
                {/* LEFT SIDE */}
                <div className="flex items-center gap-3">

                <div className="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center">
                    <ShipWheel className="text-blue-600" size={28} />
                </div>

                </div>

                {/* RIGHT SIDE */}
                <div className="flex items-center gap-9">
                <p className="text-2xl font-mono text-black font-semibold">
                    {t.dateToday}
                </p>
                <p className="text-2xl font-mono text-black font-semibold">
                    {t.time.toLocaleTimeString([], {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: true,
                    })}
                </p>
                </div>
            </header>

            {/* MAIN */}
            <main className="flex-1 flex items-center justify-center p-6">
                <ConditionalRenderingLayout
                    condition={
                        currentNavigation == 'main'
                    }
                    elseRender={''}
                >
                    <div className="text-center my-10 px-4">
                        <h1 className="text-4xl font-bold text-gray-800 mb-2">
                            Welcome to Enrollment Portal
                        </h1>
                        <p className="text-gray-500 text-lg mb-8">
                            Good day, what do you want to do?
                        </p>

                        <div className="w-full max-w-6xl mx-auto">
                            <div className="flex flex-wrap justify-center gap-4">
                            {actions.map(({ id, title, description, icon: Icon, onClick }) => (
                                <button
                                    key={id}
                                    type="button"
                                    onClick={onClick}
                                    className="h-full bg-white border-2 border-[#D1D9F0] rounded-2xl p-6 text-left
                                                hover:border-blue-500 hover:bg-blue-50 transition
                                                focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                                >
                                    <div className="flex items-center gap-4">
                                        <div className="w-14 h-14 shrink-0 bg-blue-100 text-blue-600 rounded-xl flex items-center justify-center">
                                            <Icon className="w-7 h-7" />
                                        </div>
                                        <div>
                                            <h2 className="text-xl font-semibold text-gray-800">{title}</h2>
                                            <p className="text-gray-500">{description}</p>
                                        </div>
                                    </div>
                                </button>
                            ))}
                            </div>
                        </div>
                    </div>
                </ConditionalRenderingLayout>
                <ConditionalRenderingLayout
                    condition={
                        currentNavigation == 'enrollment'
                    }
                    elseRender={''}
                >
                    <EnrollmentForm 
                        setStudentResult={setStudentResult}
                        setCurrentNavigation={setCurrentNavigation}
                        setIsCheckEnrollmentProgress={setIsCheckEnrollmentProgress}
                        onBack={onBack}
                        clearForm={clearForm}
                        form={form}
                        setForm={setForm}
                        errors={errors}
                        setErrors={setErrors}
                    />
                </ConditionalRenderingLayout>
                <ConditionalRenderingLayout
                    condition={
                        currentNavigation == 'final'
                    }
                    elseRender={''}
                >
                    <EnrollmentSteps
                        studentId={studentResult?.id}
                        steps={studentResult.enrollment_steps}
                        activeStep={studentResult.active_step}
                        isDoneEnrollment={studentResult.is_done_enrollment}
                        onBack={onBack}
                        isCheckEnrollmentProgress={isCheckEnrollmentProgress}
                        continueLabel="Proceed"
                    />
                </ConditionalRenderingLayout>
                <ConditionalRenderingLayout
                    condition={
                        currentNavigation == 'lookup'
                    }
                    elseRender={''}
                >
                    <EnrollmentStudentLookupForm 
                        onSubmit={(enrollmentNumber:any): Promise<void> => new Promise<void>(async (resolve, reject) => {
                            try {
                                let studentData = await studentService.current.findStudentByEnrollmentNumber(null, {
                                    params: {
                                        'student_enrollment_number': enrollmentNumber
                                    }
                                })
                                setIsCheckEnrollmentProgress(true)
                                setStudentResult(studentData?.data)
                                setCurrentNavigation('final')
                                resolve(studentData)
                            } catch (e) {
                                reject(e)
                            }
                        })}
                        onBack={() => onBack()}
                    />
                </ConditionalRenderingLayout>
            </main>
        {/* FOOTER */}
        <footer className="bg-white border-t p-4 text-center text-sm text-gray-500">
            <p className="italic">
            Having trouble? Please feel free approach the counter for assistance.
            </p>
        </footer>
    </div>
    )
}

export default EnrollmentScreen