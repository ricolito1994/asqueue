import React, { useState } from "react";
import { ArrowLeftToLine, ListChecks, Loader2, Hash } from "lucide-react";

type Props = {
    onSubmit: (studentEnrollmentNumber: string) => void | Promise<void>;
    onBack?: () => void;
};

const EnrollmentStudentLookupForm: React.FC<Props> = ({ onSubmit, onBack }) => {
    const [value, setValue] = useState("");
    const [localError, setLocalError] = useState("");
    const [isLoading, setIsLoading] = useState(false)

    const shownError = localError || false;

    const handleSubmit = async (e: React.FormEvent<HTMLFormElement>) => {
        try {
            e.preventDefault();
            setIsLoading(true)
            const trimmed = value.trim();
            if (!trimmed) {
                setLocalError("Please enter your student enrollment number.");
                return;
            }

            setLocalError("");
            let res = await onSubmit(trimmed);
            console.log(res)
        } catch (e: any) {
            let errors = (e.response.data?.errors)
            
            if (!errors) {
                setLocalError("No student found")
                return;
            }
            setLocalError(errors.student_enrollment_number[0])

        } finally {
            setIsLoading(false)
        }
    };

    return (
        <div className="w-full max-w-md mx-auto my-10 px-4">
            <div className="text-center mb-8">
                <h1 className="text-4xl font-bold text-gray-800 mb-2">Check Progress</h1>
                <p className="text-gray-500 text-lg">Enter your student enrollment number.</p>
            </div>

            <form
                onSubmit={handleSubmit}
                className="bg-white border-2 border-[#D1D9F0] rounded-2xl p-6 space-y-5"
            >
                <div className="text-left">
                    <label
                        htmlFor="student_enrollment_number"
                        className="block text-sm font-medium text-gray-700 mb-1"
                    >
                        Student Enrollment Number <span className="text-red-500">*</span>
                    </label>

                    <div className="relative">
                        <Hash className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" />
                        <input
                            id="student_enrollment_number"
                            name="student_enrollment_number"
                            type="text"
                            autoFocus
                            autoComplete="off"
                            value={value}
                            onChange={(e) => {
                                setValue(e.target.value);
                                if (localError) setLocalError("");
                            }}
                            placeholder="e.g. 2026-00001"
                            className={`w-full bg-white border-2 rounded-xl pl-10 pr-4 py-3 text-lg font-mono text-gray-800
                                        focus:outline-none transition
                                        ${shownError
                                            ? "border-red-500 focus:border-red-500"
                                            : "border-[#D1D9F0] focus:border-blue-500"}`}
                        />
                    </div>

                    {shownError && <p className="text-red-500 text-sm mt-1">{shownError}</p>}
                </div>

                <div className="flex flex-col gap-2 pt-1">
                    <button
                        type="submit"
                        disabled={isLoading}
                        className="w-full flex items-center gap-3 bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-3 text-left
                                   hover:border-blue-500 hover:bg-blue-50 transition
                                   disabled:opacity-60 disabled:cursor-not-allowed
                                   focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                    >
                        <div className="w-9 h-9 shrink-0 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center">
                            {isLoading ? (
                                <Loader2 className="w-5 h-5 animate-spin" />
                            ) : (
                                <ListChecks className="w-5 h-5" />
                            )}
                        </div>
                        <span className="text-base font-semibold text-gray-800">
                            {isLoading ? "Checking..." : "Check Progress"}
                        </span>
                    </button>

                    {onBack && (
                        <button
                            type="button"
                            onClick={onBack}
                            disabled={isLoading}
                            className="w-full flex items-center gap-3 bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-3 text-left
                                       hover:border-blue-500 hover:bg-blue-50 transition
                                       disabled:opacity-60 disabled:cursor-not-allowed
                                       focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                        >
                            <div className="w-9 h-9 shrink-0 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center">
                                <ArrowLeftToLine className="w-5 h-5" />
                            </div>
                            <span className="text-base font-semibold text-gray-800">Back</span>
                        </button>
                    )}
                </div>
            </form>
        </div>
    );
};

export default EnrollmentStudentLookupForm;