import React, { useState } from 'react';

const FisheryAssignUserToPool = () => {
  const [users] = useState([
    { id: 1, name: 'John Doe (Developer)', avatar: 'JD' },
    { id: 2, name: 'Jane Smith (Tester)', avatar: 'JS' },
    { id: 3, name: 'Alice Johnson (DevOps)', avatar: 'AJ' },
    { id: 4, name: 'Bob Wilson (Designer)', avatar: 'BW' }
  ]);

  const [selectedUsers, setSelectedUsers] = useState([]);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleSelectChange = (e) => {
    const selectedOptions = Array.from(e.target.options);
    const selectedUserIds = selectedOptions
      .filter(option => option.selected)
      .map(option => parseInt(option.value));

    setSelectedUsers(selectedUserIds.map(id => users.find(u => u.id === id)));
  };

  const handleRemoveUser = (userId) => {
    setSelectedUsers(prev => prev.filter(u => u.id !== userId));
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    if (selectedUsers.length === 0) {
      alert('Please select at least one user to assign');
      return;
    }

    setIsSubmitting(true);

    setTimeout(() => {
      console.log('Assigning', selectedUsers.length, 'user(s) to Development pool:',
        selectedUsers.map(u => u.name)
      );

      alert(`Successfully assigned ${selectedUsers.length} user(s) to the Development pool!`);

      setSelectedUsers([]);
      setIsSubmitting(false);
    }, 800);
  };

  return (
    <>
      <div className="fishery-page">
        <h1 className="mb-4 text-2xl font-bold">Assign Users to Development Pool</h1>

        <div className="fishery-header">
          <div className="mb-4">
            <span className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-green-100 text-green-700 font-semibold text-sm">
              <span className="inline-block w-2 h-2 rounded-full bg-green-600 animate-pulse"></span>
              Active Pool
            </span>
            <span className="ml-3 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-green-100 text-green-700 font-semibold text-sm">
              Development
            </span>
          </div>

          <button
            className="btn-icon text-blue-600 hover:text-blue-800 p-1 rounded"
            title="Pool Details"
          >
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="16" x2="12" y2="12"></line>
              <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
          </button>
        </div>

        <form id="assign-users-form" onSubmit={handleSubmit}>
          <div className="mb-6">
            <label className="block text-sm font-semibold text-gray-700 mb-2">Select Users to Assign</label>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <select
                  className="form-select"
                  multiple
                  onChange={handleSelectChange}
                  aria-label="Select users"
                >
                  {users.map(user => (
                    <option key={user.id} value={user.id}>
                      {user.name}
                    </option>
                  ))}
                </select>
              </div>

              <div>
                <div className="flex flex-wrap gap-2">
                  {selectedUsers.map(user => (
                    <div
                      key={user.id}
                      className="p-2 border-2 rounded-md"
                      style={{ borderColor: '#3b82f6' }}
                    >
                      <div className="flex items-center">
                        <div className="rounded-full bg-blue-600 text-white d-flex align-items-center justify-content-center flex-shrink-0"
                             style={{ width: '28px', height: '28px', fontSize: '0.75rem' }}>
                          {user.avatar}
                        </div>
                        <span className="ms-2 text-sm font-medium text-gray-800 truncate flex-grow-1 d-none d-sm-inline"
                              title={user.name}>
                          {user.name}
                        </span>
                        <button
                          type="button"
                          className="btn-close position-absolute"
                          style={{ top: '50%', right: '0.5rem', transform: 'translate(-50%, -50%)', fontSize: '0.8rem' }}
                          onClick={(e) => {
                            e.stopPropagation();
                            handleRemoveUser(user.id);
                          }}
                          aria-label="Remove user"
                        ></button>
                      </div>
                    </div>
                  ))}

                  <button
                    type="button"
                    className="btn-outline-primary flex items-center w-full gap-1 text-sm"
                    onClick={() => alert('Opening user selection modal...')}
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                      <line x1="12" y1="5" x2="12" y2="19"></line>
                      <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    Add More
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div className="mb-6">
            <div className="grid grid-cols-2 gap-4 mb-3">
              <div>
                <div className="flex justify-between items-center">
                  <span className="text-sm text-gray-500">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="me-1">
                      <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                      <circle cx="9" cy="7" r="4"></circle>
                      <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                      <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    Total Users
                  </span>
                  <span className="text-lg font-bold text-blue-600">4</span>
                </div>
              </div>
              <div>
                <div className="flex justify-between items-center">
                  <span className="text-sm text-gray-500">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="me-1">
                      <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                      <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    Selected
                  </span>
                  <span className="text-lg font-bold text-green-600">{selectedUsers.length}</span>
                </div>
              </div>
            </div>

            {selectedUsers.length > 0 && (
              <div className="mt-4 mb-4">
                <div className="progress">
                  <div
                    className="progress-bar bg-success"
                    role="progressbar"
                    style={{ width: `${(selectedUsers.length / users.length) * 100}%` }}
                  ></div>
                </div>
                <div className="d-flex justify-content-between small text-gray-600">
                  <span>Progress</span>
                  <span>{selectedUsers.length} of {users.length} users selected</span>
                </div>
              </div>
            )}
          </div>

          <div className="alert alert-info mb-6">
            <div className="d-flex align-items-start">
              <div className="me-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="text-info">
                  <circle cx="12" cy="12" r="10"></circle>
                  <line x1="12" y1="16" x2="12" y2="12"></line>
                  <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
              </div>
              <div>
                <h5 className="alert-heading mb-2">Pool Rules</h5>
                <ul className="mb-0 small">
                  <li>Development pool is currently active</li>
                  <li>Users can work on development projects and branches</li>
                  <li>All changes are permanent and cannot be undone</li>
                  <li>Notifications will be sent to assigned users</li>
                </ul>
              </div>
            </div>
          </div>

          <div className="d-flex justify-content-end align-items-center pt-4 border-top">
            <div className="text-gray-600 me-4 text-sm d-flex align-items-center">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" className="text-warning me-1">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
              </svg>
              Security: This assignment requires authentication
            </div>

            <button
              type="submit"
              className={`btn btn-success d-flex align-items-center gap-2 ${isSubmitting ? 'btn-primary-disabled' : ''}`}
              disabled={isSubmitting}
            >
              {isSubmitting ? (
                <>
                  <span className="spinner-border spinner-border-sm"></span>
                  Assigning...
                </>
              ) : (
                <>
                  <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                  </svg>
                  Assign to Development Pool
                </>
              )}
            </button>
          </div>
        </form>
      </div>
    </>
  );
};

export default FisheryAssignUserToPool;
